<?php
declare(strict_types=1);
namespace App\Middleware;

final class AdminOnlyMiddleware implements Middleware
{
    public function handle(): bool
    {
        $role = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
        if ($role !== 'admin') {
            http_response_code(403);
            echo '403 - Chức năng này chỉ dành cho Admin.';
            return false;
        }
        return true;
    }
}
