<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Throwable;

final class CheckoutController extends Controller
{
    public function index(): string
    {
        $cart=new CartService(); $items=$cart->getItems();
        if (!$items) { flash('error','Giỏ hàng đang trống.'); redirect('gio-hang'); }
        $subtotal=$cart->subtotal(); $coupon=(new CouponService())->applied($subtotal);
        $user=$_SESSION['user']??[]; $old=$_SESSION['_checkout_old']??[]; unset($_SESSION['_checkout_old']);
        return $this->render('checkout/index',[
            'title'=>'Thanh toán','items'=>$items,'subtotal'=>$subtotal,'coupon'=>$coupon,
            'discount'=>(float)($coupon['discount']??0),'cartCount'=>$cart->count(),
            'old'=>$old,'user'=>$user,'bankTransferConfigured'=>(new PaymentService())->isBankTransferConfigured(),
            'vnpayConfigured'=>(new PaymentService())->isVnpayConfigured(),
            'shippingQuote'=>null,
        ]);
    }

    public function store(): never
    {
        if (!$this->verifyCsrf()) { flash('error','Phiên biểu mẫu hết hạn. Vui lòng thử lại.'); redirect('thanh-toan'); }
        $input=[
            'customer_name'=>trim((string)($_POST['customer_name']??'')),
            'customer_email'=>strtolower(trim((string)($_POST['customer_email']??''))),
            'customer_phone'=>trim((string)($_POST['customer_phone']??'')),
            'province'=>trim((string)($_POST['province']??'')),
            'district'=>trim((string)($_POST['district']??'')),
            'ward'=>trim((string)($_POST['ward']??'')),
            'address_line'=>trim((string)($_POST['address_line']??'')),
            'note'=>trim((string)($_POST['note']??'')),
            'payment_method'=>(string)($_POST['payment_method']??'cod'),
        ];
        $errors=[];
        if ($input['customer_name']==='' || mb_strlen($input['customer_name'])>150) $errors[]='Họ tên người nhận là bắt buộc (tối đa 150 ký tự).';
        if (!filter_var($input['customer_email'],FILTER_VALIDATE_EMAIL)) $errors[]='Email nhận xác nhận đơn hàng không hợp lệ.';
        if (!preg_match('/^[0-9+().\s-]{8,20}$/',$input['customer_phone'])) $errors[]='Số điện thoại không hợp lệ.';
        foreach(['province'=>'tỉnh/thành','district'=>'quận/huyện','ward'=>'phường/xã','address_line'=>'địa chỉ cụ thể'] as $key=>$label) if ($input[$key]==='') $errors[]='Vui lòng chọn/nhập '.$label.'.';
        if (!in_array($input['payment_method'],['cod','bank_transfer','vnpay'],true)) $errors[]='Phương thức thanh toán không hợp lệ.';
        $paymentService=new PaymentService();
        if ($input['payment_method']==='vnpay' && !$paymentService->isVnpayConfigured()) $errors[]='VNPay chưa được cấu hình. Chọn COD/chuyển khoản hoặc bổ sung thông tin sandbox trong .env.';
        if ($input['payment_method']==='bank_transfer' && !$paymentService->isBankTransferConfigured()) $errors[]='Chưa cấu hình BANK_ID và BANK_ACCOUNT trong .env để tạo mã VietQR.';
        if ($errors) {
            $_SESSION['_checkout_old']=$input; flash('error',implode(' ',$errors)); redirect('thanh-toan');
        }
        try {
            $result=(new OrderService())->createOrder($input);
            if ($result['payment_method']==='vnpay') {
                $target=$paymentService->createVnpayUrl($result['order'],(string)($_SERVER['REMOTE_ADDR']??'127.0.0.1'));
                redirect($target,303);
            }
            redirect('dat-hang-thanh-cong/'.$result['order_code'],303);
        } catch (Throwable $e) {
            $_SESSION['_checkout_old']=$input;
            flash('error',$e->getMessage());
            redirect('thanh-toan');
        }
    }

    public function shippingQuote(): string
    {
        try {
            $province=trim((string)($_GET['province']??''));
            if ($province==='') return $this->json(['error'=>'Hãy chọn tỉnh/thành trước.'],422);
            $cart=new CartService(); $items=$cart->getItems();
            if (!$items) return $this->json(['error'=>'Giỏ hàng đang trống.'],422);
            $quote=(new OrderService())->shippingQuote($province,$items);
            return $this->json($quote);
        } catch (Throwable $e) { return $this->json(['error'=>$e->getMessage()],422); }
    }

    public function success(string $code): string
    {
        $order=(new OrderService())->findOrderForAccess($code,isset($_GET['token'])?(string)$_GET['token']:null);
        if (!$order) { http_response_code(404); return $this->render('errors/404',['title'=>'Không tìm thấy đơn hàng']); }
        $payment=new PaymentService();
        $method=(string)($order['payment']['provider']??'cod');
        $qr=($method==='bank_transfer')?$payment->bankQrUrl($order):null;
        $paymentMessage=match((string)($_GET['payment']??'')) {
            'success'=>'Thanh toán VNPay đã được xác nhận.',
            'failed'=>'Giao dịch VNPay chưa thành công. Hệ thống đã giải phóng lượng hàng giữ cho đơn này.',
            'invalid'=>'Không thể xác minh kết quả VNPay. Trạng thái đơn không được tự động đánh dấu đã thanh toán.',
            default=>null,
        };
        return $this->render('orders/success',['title'=>'Đặt hàng thành công','order'=>$order,'qrUrl'=>$qr,'paymentMessage'=>$paymentMessage]);
    }

    public function track(string $code): string
    {
        $order=(new OrderService())->findOrderForAccess($code,isset($_GET['token'])?(string)$_GET['token']:null);
        if (!$order) { http_response_code(404); return $this->render('errors/404',['title'=>'Không tìm thấy đơn hàng']); }
        $qrUrl=($order['payment']['provider']??'')==='bank_transfer'?(new PaymentService())->bankQrUrl($order):null;
        return $this->render('orders/show',['title'=>'Theo dõi đơn hàng','order'=>$order,'qrUrl'=>$qrUrl]);
    }
}
