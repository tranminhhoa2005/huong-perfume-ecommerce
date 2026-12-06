<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\OrderService;
use App\Services\PaymentService;
use Throwable;

final class PaymentController extends Controller
{
    public function vnpayReturn(): never
    {
        $code=(string)($_GET['vnp_TxnRef']??'');
        if (!(new PaymentService())->verifyVnpaySignature($_GET)) {
            @file_put_contents(dirname(__DIR__,2).'/storage/logs/payment.log','['.date('c').'] [vnpay-return] Invalid signature for order '.$code.PHP_EOL,FILE_APPEND|LOCK_EX);
            flash('error','Không xác minh được chữ ký phản hồi VNPay. Đơn hàng chưa được đánh dấu thanh toán.');
            if ($code!=='') redirect('dat-hang-thanh-cong/'.$code.'?payment=invalid');
            redirect('thanh-toan');
        }
        try {
            $result=(new OrderService())->processVnpayResult($_GET);
            redirect('dat-hang-thanh-cong/'.$result['order_code'].'?payment='.($result['success']?'success':'failed'));
        } catch (Throwable $e) {
            @file_put_contents(dirname(__DIR__,2).'/storage/logs/payment.log','['.date('c').'] [vnpay-return] '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX);
            flash('error','Không thể cập nhật trạng thái thanh toán. Đơn hàng cần được kiểm tra.');
            redirect('thanh-toan');
        }
    }

    /** Endpoint nhận thông báo server-to-server (IPN); không phụ thuộc trình duyệt khách. */
    public function vnpayIpn(): string
    {
        $service=new PaymentService();
        if (!$service->verifyVnpaySignature($_GET)) return $this->json(['RspCode'=>'97','Message'=>'Invalid signature']);
        try {
            (new OrderService())->processVnpayResult($_GET);
            return $this->json(['RspCode'=>'00','Message'=>'Confirm Success']);
        } catch (Throwable $e) {
            @file_put_contents(dirname(__DIR__,2).'/storage/logs/payment.log','['.date('c').'] [vnpay-ipn] '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX);
            return $this->json(['RspCode'=>'01','Message'=>'Order not found or processing error']);
        }
    }
}
