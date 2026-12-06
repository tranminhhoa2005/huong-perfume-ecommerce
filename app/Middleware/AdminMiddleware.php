<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\Database;
use Throwable;

final class AdminMiddleware implements Middleware
{
    public function handle(): bool
    {
        if (empty($_SESSION['user']['id'])) {
            header('Location: ' . url('dang-nhap'));
            return false;
        }
        try {
            // Đọc lại role/status để việc hạ quyền hoặc khóa user có hiệu lực ngay, không chờ session hết hạn.
            $q = Database::connection()->prepare('SELECT role,status FROM users WHERE id=? LIMIT 1');
            $q->execute([(int)$_SESSION['user']['id']]);
            $fresh = $q->fetch();
        } catch (Throwable) {
            http_response_code(503);
            echo '503 - Không thể xác thực quyền quản trị lúc này.';
            return false;
        }
        if (!$fresh || ($fresh['status'] ?? '') !== 'active') {
            unset($_SESSION['user']);
            header('Location: ' . url('dang-nhap'));
            return false;
        }
        $role = strtolower(trim((string)$fresh['role']));
        $_SESSION['user']['role'] = $role;
        if (!in_array($role, ['admin', 'staff', 'nhân viên'], true)) {
            http_response_code(403);
            echo '403 - Tài khoản không có quyền truy cập khu quản trị.';
            return false;
        }
        return true;
    }
}
