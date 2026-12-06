<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\CartService;
use Throwable;

final class CartController extends Controller
{
    public function index(): string
    {
        $cart = new CartService();
        $items = $cart->getItems();
        $subtotal = $cart->subtotal();
        $applied = (new \App\Services\CouponService())->applied($subtotal);
        $suggestedProducts=[];
        try { $exclude=array_values(array_unique(array_map('intval',array_column($items,'product_id')?:[]))); $where=$exclude?' AND p.id NOT IN ('.implode(',',array_fill(0,count($exclude),'?')).')':''; $q=\App\Core\Database::connection()->prepare("SELECT p.id,p.name,p.slug,b.name AS brand_name,MIN(v.price) AS price,MAX(v.compare_price) AS sale_price,MIN(pi.image_path) AS image,p.created_at FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id AND v.status='active' LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.status='active'{$where} GROUP BY p.id,p.name,p.slug,b.name,p.created_at ORDER BY p.created_at DESC LIMIT 4"); $q->execute($exclude); $suggestedProducts=$q->fetchAll(); } catch (\Throwable) {}
        return $this->render('cart/index', [
            'title'=>'Giỏ hàng của bạn', 'items'=>$items, 'subtotal'=>$subtotal,
            'cartCount'=>$cart->count(), 'appliedCoupon'=>$applied,
            'discount'=>(float)($applied['discount'] ?? 0), 'suggestedProducts'=>$suggestedProducts,
        ]);
    }

    public function add(): string
    {
        if (empty($_SESSION['user'])) {
            $returnTo = '';
            $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
            $refererPath = parse_url($referer, PHP_URL_PATH);
            $basePath = (string)(parse_url((string)\App\Core\App::config('app.url'), PHP_URL_PATH) ?? '');
            if (is_string($refererPath) && $refererPath !== '') {
                if ($basePath !== '' && str_starts_with($refererPath, rtrim($basePath, '/').'/')) {
                    $refererPath = substr($refererPath, strlen(rtrim($basePath, '/')) + 1);
                } else { $refererPath = ltrim($refererPath, '/'); }
                if ($refererPath !== '' && !str_contains($refererPath, '://')) $returnTo = $refererPath;
            }
            $loginUrl = url('dang-nhap'.($returnTo !== '' ? '?return_to='.rawurlencode($returnTo) : ''));
            return $this->json(['error'=>'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.','login_url'=>$loginUrl],401);
        }
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn. Hãy tải lại trang.'],419);
        try {
            $variantId=(int)($_POST['variant_id']??0); $productId=(int)($_POST['product_id']??0);
            if ($variantId < 1 && $productId > 0) {
                $q=\App\Core\Database::connection()->prepare("SELECT v.id FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.product_id=? AND v.status='active' AND p.status='active' AND v.stock_quantity>0 ORDER BY v.size_ml ASC LIMIT 1");
                $q->execute([$productId]); $variantId=(int)$q->fetchColumn();
            }
            $result=(new CartService())->add($variantId,(int)($_POST['quantity']??1));
            return $this->json(['message'=>'Đã thêm sản phẩm vào giỏ hàng.']+$result);
        } catch (Throwable $e) { return $this->json(['error'=>$e->getMessage()],422); }
    }

    public function update(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn.'],419);
        try {
            $cart=new CartService();
            $hadCoupon=!empty($_SESSION['coupon_code']);
            $result=$cart->update((int)($_POST['variant_id']??0),(int)($_POST['quantity']??0));
            $applied=(new \App\Services\CouponService())->applied((float)$result['subtotal']);
            return $this->json(['message'=>'Đã cập nhật giỏ hàng.','discount'=>(float)($applied['discount']??0),'coupon_code'=>$applied['coupon']['code']??null,'coupon_removed'=>$hadCoupon && !$applied,'freeship'=>!empty($applied['freeship'])]+$result);
        } catch (Throwable $e) { return $this->json(['error'=>$e->getMessage()],422); }
    }

    public function remove(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn.'],419);
        try {
            $result=(new CartService())->remove((int)($_POST['variant_id']??0));
            return $this->json(['message'=>'Đã xóa sản phẩm khỏi giỏ hàng.']+$result);
        } catch (Throwable $e) { return $this->json(['error'=>$e->getMessage()],422); }
    }

    public function count(): string
    {
        try { return $this->json(['count'=>(new CartService())->count()]); }
        catch (Throwable) { return $this->json(['count'=>0]); }
    }

    public function removeCoupon(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn.'],419);
        unset($_SESSION['coupon_code']);
        try { $subtotal=(new CartService())->subtotal(); }
        catch (Throwable $e) { return $this->json(['error'=>$e->getMessage()],422); }
        return $this->json(['message'=>'Đã bỏ mã giảm giá.','subtotal'=>$subtotal,'discount'=>0,'count'=>(new CartService())->count()]);
    }

    public function applyCoupon(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn.'],419);
        try {
            $cart=new CartService(); $subtotal=$cart->subtotal();
            if ($subtotal <= 0) throw new \RuntimeException('Giỏ hàng đang trống.');
            $coupon=(new \App\Services\CouponService())->validate((string)($_POST['code']??''),$subtotal);
            $_SESSION['coupon_code']=(string)$coupon['code'];
            $discount=(new \App\Services\CouponService())->discount($coupon,$subtotal);
            return $this->json([
                'message'=>'Áp dụng mã giảm giá thành công.', 'code'=>$coupon['code'],
                'discount'=>$discount,'discount_formatted'=>money_format_vnd($discount),
                'freeship'=>$coupon['discount_type']==='freeship',
                'subtotal'=>$subtotal,'subtotal_formatted'=>money_format_vnd($subtotal),
                'type'=>$coupon['discount_type'],
            ]);
        } catch (Throwable $e) { unset($_SESSION['coupon_code']); return $this->json(['error'=>$e->getMessage()],422); }
    }
}
