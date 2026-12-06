<?php
declare(strict_types=1);
namespace App\Middleware;
class CsrfMiddleware implements Middleware {
 public function handle(): bool {
  if (in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['POST','PUT','DELETE'], true)) {
   $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
   if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) { http_response_code(419); echo '419 - Phiên làm việc hết hạn. Hãy tải lại trang.'; return false; }
  } return true;
 }
}
