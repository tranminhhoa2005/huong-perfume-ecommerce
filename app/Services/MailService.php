<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class MailService
{
    public function sendOrderConfirmation(array $order,array $items,string $token): void
    {
        if (!filter_var((string)$order['customer_email'],FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email người nhận đơn không hợp lệ.');
        $trackingUrl=url('don-hang/'.$order['order_code']).'?token='.rawurlencode($token);
        $body=$this->renderTemplate('order-confirmation',['order'=>$order,'items'=>$items,'trackingUrl'=>$trackingUrl]);
        $mail=$this->makeMailer();
        $mail->addAddress((string)$order['customer_email'],(string)$order['customer_name']);
        $mail->Subject='Hương xác nhận đơn hàng '.$order['order_code'];
        $mail->Body=$body;
        $mail->AltBody='Hương đã nhận đơn '.$order['order_code'].'. Tổng thanh toán: '.money_format_vnd($order['total_amount']).'. Theo dõi: '.$trackingUrl;
        $mail->send();
    }

    public function sendAdminOrderNotice(array $order,array $items,string $token): void
    {
        $admin=trim((string)($_ENV['MAIL_ADMIN_ADDRESS']??''));
        if (!filter_var($admin,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Chưa cấu hình MAIL_ADMIN_ADDRESS để gửi thông báo quản trị.');
        $trackingUrl=url('don-hang/'.$order['order_code']).'?token='.rawurlencode($token);
        $body=$this->renderTemplate('admin-order-notice',['order'=>$order,'items'=>$items,'trackingUrl'=>$trackingUrl]);
        $mail=$this->makeMailer();
        $mail->addAddress($admin,'Quản trị Hương');
        $mail->Subject='Đơn hàng mới '.$order['order_code'].' · '.money_format_vnd($order['total_amount']);
        $mail->Body=$body;
        $mail->AltBody='Đơn hàng mới '.$order['order_code'].' từ '.$order['customer_name'].' - '.$order['customer_phone'].' - Tổng '.money_format_vnd($order['total_amount']).'. Xem đơn: '.$trackingUrl;
        $mail->send();
    }

    public static function logError(string $context,Throwable $e): void
    {
        $file=dirname(__DIR__,2).'/storage/logs/mail.log';
        @file_put_contents($file,'['.date('c').'] ['.$context.'] '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX);
    }

    private function makeMailer(): PHPMailer
    {
        $config=(array)App::config('app.mail');
        if (empty($config['host']) || empty($config['username']) || empty($config['password'])) throw new RuntimeException('Chưa cấu hình MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD trong .env.');
        $mail=new PHPMailer(true);
        $mail->isSMTP(); $mail->Host=(string)$config['host']; $mail->SMTPAuth=true;
        $mail->Username=(string)$config['username']; $mail->Password=(string)$config['password'];
        $mail->Port=(int)($config['port']??587); $mail->CharSet='UTF-8'; $mail->isHTML(true);
        $encryption=strtolower((string)($config['encryption']??'tls'));
        if (in_array($encryption,['ssl','smtps'],true)) $mail->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS;
        elseif (in_array($encryption,['tls','starttls'],true)) $mail->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;
        else $mail->SMTPSecure='';
        $from=(string)($config['from_address']?:$config['username']);
        $mail->setFrom($from,(string)($config['from_name']??'Hương'));
        $mail->Timeout=10;
        return $mail;
    }

    private function renderTemplate(string $name,array $data): string
    {
        $file=dirname(__DIR__).'/Views/emails/'.$name.'.php';
        if (!is_file($file)) throw new RuntimeException('Không tìm thấy mẫu email: '.$name);
        extract($data,EXTR_SKIP);
        ob_start();
        try { require $file; return (string)ob_get_clean(); }
        catch (Throwable $e) { ob_end_clean(); throw $e; }
    }
}
