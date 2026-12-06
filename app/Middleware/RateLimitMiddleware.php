<?php
declare(strict_types=1);
namespace App\Middleware;
class RateLimitMiddleware implements Middleware {
 public function __construct(private int $max = 60, private int $window = 60) {}
 public function handle(): bool {
  $key = 'rate_' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . ($_SERVER['REQUEST_URI'] ?? '/'));
  $now = time(); $entry = $_SESSION[$key] ?? ['start' => $now, 'count' => 0];
  if ($now - $entry['start'] >= $this->window) $entry = ['start' => $now, 'count' => 0];
  if ($entry['count'] >= $this->max) { http_response_code(429); echo 'Bạn thao tác quá nhanh. Vui lòng thử lại sau.'; return false; }
  $entry['count']++; $_SESSION[$key] = $entry; return true;
 }
}
