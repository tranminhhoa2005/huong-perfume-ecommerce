<?php
declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Hương',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
    'url' => rtrim($_ENV['APP_URL'] ?? 'http://localhost/huong', '/'),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
    'key' => $_ENV['APP_KEY'] ?? '',
    'mail' => [
        'host' => $_ENV['MAIL_HOST'] ?? '',
        'port' => (int)($_ENV['MAIL_PORT'] ?? 587),
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => $_ENV['MAIL_PASSWORD'] ?? '',
        'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
        'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'no-reply@huong.vn',
        'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Hương',
        'admin_address' => $_ENV['MAIL_ADMIN_ADDRESS'] ?? '',
    ],
    'vnpay' => [
        'tmn_code' => $_ENV['VNPAY_TMN_CODE'] ?? '',
        'hash_secret' => $_ENV['VNPAY_HASH_SECRET'] ?? '',
        'url' => $_ENV['VNPAY_URL'] ?? '',
        'return_url' => $_ENV['VNPAY_RETURN_URL'] ?? '',
    ],
    'bank' => [
        'id' => $_ENV['BANK_ID'] ?? '',
        'account' => $_ENV['BANK_ACCOUNT'] ?? '',
        'name' => $_ENV['BANK_NAME'] ?? '',
        'account_name' => $_ENV['BANK_ACCOUNT_NAME'] ?? '',
    ],
];
