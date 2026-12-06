<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use RuntimeException;

final class PaymentService
{
    public function isVnpayConfigured(): bool
    {
        $config=(array)App::config('app.vnpay');
        return trim((string)($config['tmn_code']??''))!=='' && trim((string)($config['hash_secret']??''))!=='' && trim((string)($config['url']??''))!=='' && trim((string)($config['return_url']??''))!=='';
    }

    public function isBankTransferConfigured(): bool
    {
        return trim((string)($_ENV['BANK_ID']??''))!=='' && trim((string)($_ENV['BANK_ACCOUNT']??''))!=='';
    }

    /** Tạo redirect URL VNPay sandbox, ký trên bộ tham số đã sắp xếp theo chuẩn HMAC-SHA512. */
    public function createVnpayUrl(array $order,string $ipAddress): string
    {
        if (!$this->isVnpayConfigured()) throw new RuntimeException('Chưa cấu hình VNPay sandbox trong file .env.');
        $config=(array)App::config('app.vnpay'); $now=new \DateTimeImmutable('now');
        $params=[
            'vnp_Version'=>'2.1.0','vnp_Command'=>'pay','vnp_TmnCode'=>(string)$config['tmn_code'],
            'vnp_Amount'=>(string)(int)round((float)$order['total_amount']*100),
            'vnp_CurrCode'=>'VND','vnp_TxnRef'=>(string)$order['order_code'],
            'vnp_OrderInfo'=>'Thanh toan don hang '.(string)$order['order_code'],
            'vnp_OrderType'=>'other','vnp_Locale'=>'vn','vnp_ReturnUrl'=>(string)$config['return_url'],
            'vnp_IpAddr'=>$this->normalizeIp($ipAddress),
            'vnp_CreateDate'=>$now->format('YmdHis'),'vnp_ExpireDate'=>$now->modify('+15 minutes')->format('YmdHis'),
        ];
        ksort($params);
        $hashData=http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $secureHash=hash_hmac('sha512',$hashData,(string)$config['hash_secret']);
        return rtrim((string)$config['url'],'?').'?'.http_build_query($params, '', '&', PHP_QUERY_RFC1738).'&vnp_SecureHash='.$secureHash;
    }

    /** Chỉ tin kết quả có chữ ký hợp lệ; bỏ SecureHash trước khi tính lại. */
    public function verifyVnpaySignature(array $params): bool
    {
        $received=strtolower((string)($params['vnp_SecureHash']??''));
        if ($received==='' || !$this->isVnpayConfigured()) return false;
        unset($params['vnp_SecureHash'],$params['vnp_SecureHashType']);
        $secureData=[];
        foreach ($params as $key=>$value) {
            if (str_starts_with((string)$key,'vnp_') && $value!==null && $value!=='') $secureData[(string)$key]=(string)$value;
        }
        ksort($secureData);
        $hashData=http_build_query($secureData, '', '&', PHP_QUERY_RFC1738);
        $config=(array)App::config('app.vnpay');
        $calculated=strtolower(hash_hmac('sha512',$hashData,(string)$config['hash_secret']));
        return hash_equals($calculated,$received);
    }

    public function bankQrUrl(array $order): ?string
    {
        $bank=trim((string)($_ENV['BANK_ID']??'')); $account=trim((string)($_ENV['BANK_ACCOUNT']??''));
        if ($bank==='' || $account==='') return null;
        $query=http_build_query(['amount'=>(int)round((float)$order['total_amount']),'addInfo'=>'DH'.$order['order_code'],'accountName'=>(string)($_ENV['BANK_ACCOUNT_NAME']??'')]);
        return 'https://img.vietqr.io/image/'.rawurlencode($bank).'-'.rawurlencode($account).'-compact2.png?'.$query;
    }

    private function normalizeIp(string $ip): string
    {
        if (filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) return $ip;
        // VNPay expects IPv4 in many integration examples; do not trust arbitrary X-Forwarded-For.
        return '127.0.0.1';
    }
}
