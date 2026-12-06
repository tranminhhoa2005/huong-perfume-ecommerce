<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
final class NewsletterController extends Controller
{
 public function subscribe(): string {
  if (!$this->verifyCsrf()) return $this->json(['ok'=>false,'message'=>'Phiên đã hết hạn. Tải lại trang rồi thử lại.'],419);
  $email=strtolower(trim((string)($_POST['email']??'')));
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)) return $this->json(['ok'=>false,'message'=>'Vui lòng nhập email hợp lệ.'],422);
  $q=Database::connection()->prepare("INSERT INTO newsletter_subscribers(email,status,subscribed_at) VALUES(?,'subscribed',NOW()) ON DUPLICATE KEY UPDATE status='subscribed',subscribed_at=NOW(),unsubscribed_at=NULL"); $q->execute([$email]);
  return $this->json(['ok'=>true,'message'=>'Đăng ký nhận tin thành công. Cảm ơn bạn!']);
 }
}
