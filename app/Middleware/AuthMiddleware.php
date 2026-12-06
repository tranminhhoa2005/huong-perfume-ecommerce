<?php
declare(strict_types=1);
namespace App\Middleware;
class AuthMiddleware implements Middleware {
 public function handle(): bool { if (empty($_SESSION['user'])) { header('Location: ' . url('dang-nhap')); return false; } return true; }
}
