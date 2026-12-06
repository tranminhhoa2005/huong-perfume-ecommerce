<?php
declare(strict_types=1);

namespace App\Core;

use Dotenv\Dotenv;
use Throwable;

final class App
{
    private static array $config = [];

    public static function boot(string $root): void
    {
        if (is_file($root . '/.env')) {
            Dotenv::createImmutable($root)->safeLoad();
        }
        self::$config = [
            'app' => require $root . '/config/app.php',
            'database' => require $root . '/config/database.php',
        ];
        date_default_timezone_set(self::$config['app']['timezone']);

        // Security headers (Apache config mirrors these for static assets).
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self' https://*.vnpay.vn https://pay.oson.vn; img-src 'self' data: https:; font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; connect-src 'self' https://provinces.open-api.vn https://*.vnpay.vn");
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) return false;
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        set_exception_handler(static function (Throwable $e): void {
            $log = dirname(__DIR__, 2) . '/storage/logs/app.log';
            @file_put_contents($log, '[' . date('c') . '] ' . $e . PHP_EOL, FILE_APPEND);
            http_response_code(500);
            if ((self::$config['app']['debug'] ?? false) === true) {
                echo '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
            } else {
                echo 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
            }
        });

        // Cookie session chỉ dùng HTTPS khi request hiện tại thực sự chạy qua HTTPS.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params([
                'lifetime' => 0, 'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true, 'samesite' => 'Lax',
            ]);
            session_start();
        }
        // Idle timeout 30 phút; rotate session id periodically and after auth transitions.
        $now = time();
        if (isset($_SESSION['_last_activity']) && ($now - (int)$_SESSION['_last_activity']) > 1800) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) { $params = session_get_cookie_params(); setcookie(session_name(), '', ['expires' => $now - 42000, 'path' => $params['path'] ?: '/', 'domain' => $params['domain'] ?? '', 'secure' => (bool)($params['secure'] ?? false), 'httponly' => true, 'samesite' => 'Lax']); }
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = $now;
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function config(?string $key = null): mixed
    {
        if ($key === null) return self::$config;
        $parts = explode('.', $key);
        $value = self::$config;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) return null;
            $value = $value[$part];
        }
        return $value;
    }
}
