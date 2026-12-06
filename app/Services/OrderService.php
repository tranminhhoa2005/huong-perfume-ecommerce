<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

final class OrderService
{
    public function __construct(private ?PDO $db = null) { $this->db ??= Database::connection(); }

    public function shippingQuote(string $province, ?array $items = null): array
    {
        $items ??= (new CartService())->getItems();
        $weight = 0;
        foreach ($items as $item) $weight += max(0,(int)($item['weight_gram']??100)) * (int)$item['quantity'];
        $fee = $this->shippingFee($province,$weight);
        $subtotal = 0.0;
        foreach ($items as $item) $subtotal += (float)$item['price'] * (int)$item['quantity'];
        $coupon=(new CouponService())->applied($subtotal);
        if (!empty($coupon['freeship'])) $fee=0.0;
        return ['province'=>$province,'weight_gram'=>$weight,'shipping_fee'=>$fee,'shipping_formatted'=>money_format_vnd($fee),'free_shipping'=>!empty($coupon['freeship'])];
    }

    /** Tạo order, items, payment, trừ kho và tiêu thụ coupon trong một transaction. */
    public function createOrder(array $input): array
    {
        $cart = new CartService();
        $itemsBefore = $cart->getItems();
        if (!$itemsBefore) throw new RuntimeException('Giỏ hàng đang trống.');
        $method=(string)($input['payment_method']??'cod');
        if (!in_array($method,['cod','bank_transfer','vnpay'],true)) throw new RuntimeException('Phương thức thanh toán không hợp lệ.');
        $userId=(int)($_SESSION['user']['id']??0); $userId=$userId>0?$userId:null;
        $cartId=null;
        if ($userId !== null) {
            $q=$this->db->prepare("SELECT id FROM carts WHERE user_id=? AND status='active' ORDER BY id DESC LIMIT 1");
            $q->execute([$userId]); $found=$q->fetchColumn(); $cartId=$found?(int)$found:null;
        }
        $this->db->beginTransaction();
        try {
            // Reload + lock each variant to prevent checkout with stale price/stock.
            $items=[]; $subtotal=0.0; $weight=0;
            foreach ($itemsBefore as $previous) {
                $q=$this->db->prepare("SELECT v.id AS variant_id,v.product_id,v.sku AS variant_sku,v.size_ml,v.price,v.stock_quantity,v.weight_gram,p.name AS product_name,p.status AS product_status,v.status AS variant_status FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? FOR UPDATE");
                $q->execute([(int)$previous['variant_id']]); $row=$q->fetch();
                $qty=(int)$previous['quantity'];
                if (!$row || $row['product_status']!=='active' || $row['variant_status']!=='active') throw new RuntimeException('Một sản phẩm trong giỏ không còn khả dụng.');
                if ($qty<1 || $qty>(int)$row['stock_quantity']) throw new RuntimeException('Tồn kho đã thay đổi với sản phẩm '.$row['product_name'].'. Hãy kiểm tra lại giỏ hàng.');
                $row['quantity']=$qty; $row['line_total']=round((float)$row['price']*$qty,2);
                $items[]=$row; $subtotal+=$row['line_total']; $weight+=(int)$row['weight_gram']*$qty;
            }
            $subtotal=round($subtotal,2);
            $coupon=null; $discount=0.0; $freeship=false;
            $couponCode=(string)($_SESSION['coupon_code']??'');
            if ($couponCode!=='') {
                try {
                    $coupon=(new CouponService($this->db))->validate($couponCode,$subtotal,true);
                    $discount=(new CouponService($this->db))->discount($coupon,$subtotal);
                    $freeship=$coupon['discount_type']==='freeship';
                } catch (RuntimeException $couponError) {
                    unset($_SESSION['coupon_code']);
                    throw $couponError;
                }
            }
            $shippingFee=$this->shippingFee((string)$input['province'],$weight);
            if ($freeship) $shippingFee=0.0;
            $total=max(0,round($subtotal-$discount+$shippingFee,2));

            $orderCode='HD'.date('ymdHis').strtoupper(bin2hex(random_bytes(2)));
            $accessToken=bin2hex(random_bytes(32));
            $addressSnapshot=implode(', ',array_filter([
                trim((string)$input['address_line']),trim((string)$input['ward']),trim((string)$input['district']),trim((string)$input['province'])
            ],static fn($v)=>$v!==''));
            $addressId=null;
            if ($userId!==null) {
                $q=$this->db->prepare('INSERT INTO addresses(user_id,recipient_name,phone,province,district,ward,address_line,is_default) VALUES(?,?,?,?,?,?,?,0)');
                $q->execute([$userId,trim((string)$input['customer_name']),trim((string)$input['customer_phone']),trim((string)$input['province']),trim((string)$input['district']),trim((string)$input['ward']),trim((string)$input['address_line'])]);
                $addressId=(int)$this->db->lastInsertId();
            }
            $q=$this->db->prepare("INSERT INTO orders(order_code,user_id,address_id,coupon_id,customer_name,customer_email,customer_phone,shipping_address,subtotal,discount_amount,shipping_fee,total_amount,status,payment_status,note,placed_at,order_access_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'pending','unpaid',?,NOW(),?)");
            $q->execute([$orderCode,$userId,$addressId,$coupon?(int)$coupon['id']:null,trim((string)$input['customer_name']),strtolower(trim((string)$input['customer_email'])),trim((string)$input['customer_phone']),$addressSnapshot,$subtotal,$discount,$shippingFee,$total,trim((string)($input['note']??'')),hash('sha256',$accessToken)]);
            $orderId=(int)$this->db->lastInsertId();
            $history=$this->db->prepare("INSERT INTO order_status_history(order_id,status,note,changed_by) VALUES(?,'pending','Đơn hàng được tạo',NULL)"); $history->execute([$orderId]);

            foreach ($items as $item) {
                $q=$this->db->prepare('INSERT INTO order_items(order_id,variant_id,product_name,variant_sku,size_ml,unit_price,quantity,line_total) VALUES(?,?,?,?,?,?,?,?)');
                $q->execute([$orderId,(int)$item['variant_id'],$item['product_name'],$item['variant_sku'],$item['size_ml'],$item['price'],$item['quantity'],$item['line_total']]);
                $q=$this->db->prepare('UPDATE product_variants SET stock_quantity=stock_quantity-? WHERE id=? AND stock_quantity>=?');
                $q->execute([(int)$item['quantity'],(int)$item['variant_id'],(int)$item['quantity']]);
                if ($q->rowCount()!==1) throw new RuntimeException('Không thể giữ tồn kho. Hãy thử lại.');
                $q=$this->db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'sale',?,'order',?,?)");
                $q->execute([(int)$item['variant_id'],$userId,-(int)$item['quantity'],$orderId,'Giữ hàng cho đơn '.$orderCode]);
            }
            if ($coupon) {
                $q=$this->db->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=?');
                $q->execute([(int)$coupon['id']]);
            }
            $provider=['cod'=>'cod','bank_transfer'=>'bank_transfer','vnpay'=>'vnpay'][$method];
            $payload=json_encode(['method'=>$method,'shipping_weight_gram'=>$weight],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $q=$this->db->prepare("INSERT INTO payments(order_id,provider,amount,status,payload) VALUES(?,?,?,'pending',?)");
            $q->execute([$orderId,$provider,$total,$payload]);

            if ($cartId!==null) {
                $q=$this->db->prepare('DELETE FROM cart_items WHERE cart_id=?'); $q->execute([$cartId]);
                $q=$this->db->prepare("UPDATE carts SET status='converted',updated_at=NOW() WHERE id=?"); $q->execute([$cartId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }

        $_SESSION['cart']=[]; unset($_SESSION['coupon_code']);
        $_SESSION['last_order_code']=$orderCode;
        $_SESSION['order_access'][$orderCode]=$accessToken;
        if (count($_SESSION['order_access'])>10) $_SESSION['order_access']=array_slice($_SESSION['order_access'],-10,null,true);
        $order=['id'=>$orderId,'order_code'=>$orderCode,'customer_name'=>trim((string)$input['customer_name']),
            'customer_email'=>strtolower(trim((string)$input['customer_email'])),'customer_phone'=>trim((string)$input['customer_phone']),
            'shipping_address'=>$addressSnapshot,'subtotal'=>$subtotal,'discount_amount'=>$discount,'shipping_fee'=>$shippingFee,
            'total_amount'=>$total,'status'=>'pending','payment_status'=>'unpaid','note'=>trim((string)($input['note']??'')),
            'user_id'=>$userId,'coupon_id'=>$coupon?(int)$coupon['id']:null,'payment_method'=>$method];
        $this->sendOrderEmailsSafely($order,$items,$accessToken);
        return ['order'=>$order,'items'=>$items,'access_token'=>$accessToken,'order_code'=>$orderCode,'payment_method'=>$method];
    }

    public function findOrderForAccess(string $code, ?string $token = null): ?array
    {
        $q=$this->db->prepare('SELECT * FROM orders WHERE order_code=? LIMIT 1'); $q->execute([$code]); $order=$q->fetch();
        if (!$order) return null;
        $userId=(int)($_SESSION['user']['id']??0);
        $authorized=($userId>0 && $userId===(int)($order['user_id']??0));
        if (!$authorized && $token!==null && $token!=='') $authorized=hash_equals((string)$order['order_access_hash'],hash('sha256',$token));
        if (!$authorized && !empty($_SESSION['order_access'][$code])) $authorized=hash_equals((string)$order['order_access_hash'],hash('sha256',(string)$_SESSION['order_access'][$code]));
        if (!$authorized) return null;
        $q=$this->db->prepare('SELECT * FROM order_items WHERE order_id=? ORDER BY id'); $q->execute([(int)$order['id']]);
        $order['items']=$q->fetchAll();
        $q=$this->db->prepare('SELECT provider,amount,status,payload,transaction_code,paid_at FROM payments WHERE order_id=? ORDER BY id DESC LIMIT 1'); $q->execute([(int)$order['id']]);
        $order['payment']=$q->fetch()?:null;
        return $order;
    }

    /** Xử lý return/IPN sau khi PaymentService đã xác minh chữ ký HMAC. */
    public function processVnpayResult(array $params): array
    {
        $code=(string)($params['vnp_TxnRef']??''); $success=(string)($params['vnp_ResponseCode']??'')==='00' && (string)($params['vnp_TransactionStatus']??'')==='00';
        if ($code==='') throw new RuntimeException('Thiếu mã tham chiếu giao dịch.');
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT o.*,p.id AS payment_id,p.status AS payment_status_current,p.amount AS payment_amount FROM orders o JOIN payments p ON p.order_id=o.id WHERE o.order_code=? AND p.provider=\'vnpay\' ORDER BY p.id DESC LIMIT 1 FOR UPDATE');
            $q->execute([$code]); $row=$q->fetch();
            if (!$row) throw new RuntimeException('Không tìm thấy đơn hàng thanh toán VNPay.');
            if ((int)($params['vnp_Amount']??0)!==(int)round((float)$row['payment_amount']*100)) $success=false;
            if ($row['payment_status_current']!=='pending') {
                $this->db->commit();
                return ['order_code'=>$code,'success'=>$row['payment_status_current']==='success','already_processed'=>true];
            }
            $payload=json_encode($params,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR);
            if ($success) {
                $transactionCode=trim((string)($params['vnp_TransactionNo']??''));
                if ($transactionCode==='') $transactionCode='VNPAY-'.$code;
                $q=$this->db->prepare("UPDATE payments SET status='success',transaction_code=?,payload=?,paid_at=NOW(),updated_at=NOW() WHERE id=? AND status='pending'");
                $q->execute([$transactionCode,$payload,(int)$row['payment_id']]);
                $q=$this->db->prepare("UPDATE orders SET payment_status='paid',status='confirmed',updated_at=NOW() WHERE id=?");
                $q->execute([(int)$row['id']]);
                if ((string)$row['status']!=='confirmed') { $history=$this->db->prepare("INSERT INTO order_status_history(order_id,status,note,changed_by) VALUES(?,'confirmed','Thanh toán VNPay được xác nhận',NULL)"); $history->execute([(int)$row['id']]); }
            } else {
                $q=$this->db->prepare("UPDATE payments SET status='failed',payload=?,updated_at=NOW() WHERE id=? AND status='pending'");
                $q->execute([$payload,(int)$row['payment_id']]);
                $q=$this->db->prepare("UPDATE orders SET payment_status='failed',status='cancelled',updated_at=NOW() WHERE id=?");
                $q->execute([(int)$row['id']]);
                if ((string)$row['status']!=='cancelled') { $history=$this->db->prepare("INSERT INTO order_status_history(order_id,status,note,changed_by) VALUES(?,'cancelled','Thanh toán VNPay thất bại, đơn đã hủy',NULL)"); $history->execute([(int)$row['id']]); }
                $itemsQ=$this->db->prepare('SELECT variant_id,quantity FROM order_items WHERE order_id=? AND variant_id IS NOT NULL');
                $itemsQ->execute([(int)$row['id']]);
                foreach ($itemsQ->fetchAll() as $item) {
                    $q=$this->db->prepare('UPDATE product_variants SET stock_quantity=stock_quantity+? WHERE id=?');
                    $q->execute([(int)$item['quantity'],(int)$item['variant_id']]);
                    $q=$this->db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'return',?,'order',?,?)");
                    $q->execute([(int)$item['variant_id'],$row['user_id']?(int)$row['user_id']:null,(int)$item['quantity'],(int)$row['id'],'Hoàn tồn do thanh toán VNPay thất bại '.$code]);
                }
                if (!empty($row['coupon_id'])) { $q=$this->db->prepare('UPDATE coupons SET used_count=GREATEST(used_count-1,0) WHERE id=?'); $q->execute([(int)$row['coupon_id']]); }
            }
            $this->db->commit();
            return ['order_code'=>$code,'success'=>$success,'already_processed'=>false];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function findOrderByCode(string $code): ?array
    {
        $q=$this->db->prepare('SELECT * FROM orders WHERE order_code=? LIMIT 1'); $q->execute([$code]); $order=$q->fetch();
        return $order?:null;
    }

    private function shippingFee(string $province, int $weight): float
    {
        $rateProvince=$province;
        $normalized=mb_strtolower($province,'UTF-8');
        if (str_contains($normalized,'hà nội')) $rateProvince='Hà Nội';
        elseif (str_contains($normalized,'hồ chí minh')) $rateProvince='TP. Hồ Chí Minh';
        $q=$this->db->prepare("SELECT fee FROM shipping_rates WHERE status='active' AND (province=? OR province IS NULL OR province='') AND min_weight_gram<=? AND (max_weight_gram IS NULL OR max_weight_gram>=?) ORDER BY CASE WHEN province=? THEN 0 ELSE 1 END, min_weight_gram DESC, id DESC LIMIT 1");
        $q->execute([$rateProvince,max(0,$weight),max(0,$weight),$rateProvince]);
        $fee=$q->fetchColumn();
        return $fee!==false?(float)$fee:(float)($_ENV['DEFAULT_SHIPPING_FEE']??30000);
    }

    private function sendOrderEmailsSafely(array $order,array $items,string $token): void
    {
        try { (new MailService())->sendOrderConfirmation($order,$items,$token); }
        catch (Throwable $e) { MailService::logError('customer-order-mail',$e); }
        try { (new MailService())->sendAdminOrderNotice($order,$items,$token); }
        catch (Throwable $e) { MailService::logError('admin-order-mail',$e); }
    }
}
