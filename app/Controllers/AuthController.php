<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class AuthController extends Controller
{
    public function register(): string { return $this->render('auth/register',['title'=>'Tạo tài khoản']); }
    public function registerStore(): never
    {
        if (!$this->verifyCsrf()) { security_log('csrf.register', ['path' => '/dang-ky']); flash('error','Phiên biểu mẫu hết hạn. Vui lòng thử lại.'); redirect('dang-ky'); }
        if (!empty($_POST['website'] ?? '') || !security_rate_limit('register', 5, 3600)) { security_log('register.blocked', ['path' => '/dang-ky', 'reason' => 'honeypot_or_rate_limit']); flash('error','Không thể xử lý yêu cầu lúc này. Vui lòng thử lại sau.'); redirect('dang-ky'); }
        $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirmation']??'');
        $errors=[];
        if ($name==='') $errors[]='Vui lòng nhập họ tên.';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Email không hợp lệ.';
        if (strlen($password)<8 || !preg_match('/[A-Za-z]/',$password) || !preg_match('/\d/',$password)) $errors[]='Mật khẩu cần ít nhất 8 ký tự, gồm chữ và số.';
        if ($password!==$confirm) $errors[]='Mật khẩu xác nhận không khớp.';
        if (!$errors) {
            $db=Database::connection(); $q=$db->prepare('SELECT id FROM users WHERE email=? LIMIT 1'); $q->execute([$email]);
            if ($q->fetch()) $errors[]='Email này đã được đăng ký.';
        }
        if ($errors) { flash('error',implode(' ',$errors)); $_SESSION['_old']=['name'=>$name,'email'=>$email]; redirect('dang-ky'); }
        $q=Database::connection()->prepare("INSERT INTO users(name,email,password,role,status) VALUES(?,?,?,'customer','active')"); $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        session_regenerate_id(true); $_SESSION['_csrf']=bin2hex(random_bytes(32)); $_SESSION['_last_activity']=time(); $_SESSION['user']=['id'=>(int)Database::connection()->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'customer'];
        try { (new \App\Services\CartService())->mergeSessionIntoMember(); } catch (Throwable $e) { @file_put_contents(dirname(__DIR__,2).'/storage/logs/cart.log','['.date('c').'] '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX); }
        flash('success','Tài khoản đã được tạo. Chào mừng bạn đến với Hương!'); redirect('');
    }
    public function login(): string { return $this->render('auth/login',['title'=>'Đăng nhập']); }
    public function loginStore(): never
    {
        if (!$this->verifyCsrf()) { security_log('csrf.login', ['path' => '/dang-nhap']); flash('error','Phiên biểu mẫu hết hạn.'); redirect('dang-nhap'); }
        if (!security_rate_limit('login-ip', 20, 900)) { security_log('login.rate_limited', ['path' => '/dang-nhap']); flash('error','Bạn thao tác quá nhanh. Hãy thử lại sau 15 phút.'); redirect('dang-nhap'); }
        $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??''); $ip=substr((string)($_SERVER['REMOTE_ADDR']??'unknown'),0,45); $db=Database::connection();
        $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL, ip_address VARCHAR(45) NOT NULL, attempted_at DATETIME NOT NULL, INDEX idx_login_attempts_lookup(email,ip_address,attempted_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $q=$db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'); $q->execute([$email,$ip]);
        if ((int)$q->fetchColumn()>=5) { flash('error','Bạn đã nhập sai quá 5 lần. Hãy thử lại sau 15 phút.'); redirect('dang-nhap'); }
        $q=$db->prepare("SELECT id,name,email,password,role,status FROM users WHERE email=? LIMIT 1"); $q->execute([$email]); $user=$q->fetch();
        if (!$user || !password_verify($password,(string)$user['password']) || $user['status']!=='active') {
            $q=$db->prepare('INSERT INTO login_attempts(email,ip_address,attempted_at) VALUES(?,?,NOW())'); $q->execute([$email,$ip]); security_log('login.failed', ['path' => '/dang-nhap', 'email_hash' => hash('sha256', $email), 'reason' => 'invalid_credentials']);
            flash('error','Email hoặc mật khẩu không chính xác.'); $_SESSION['_old']=['email'=>$email]; redirect('dang-nhap');
        }
        $q=$db->prepare('DELETE FROM login_attempts WHERE email=? AND ip_address=?'); $q->execute([$email,$ip]);
        session_regenerate_id(true); $_SESSION['_csrf']=bin2hex(random_bytes(32)); $_SESSION['_last_activity']=time(); $_SESSION['user']=['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
        try { (new \App\Services\CartService())->mergeSessionIntoMember(); } catch (Throwable $e) { @file_put_contents(dirname(__DIR__,2).'/storage/logs/cart.log','['.date('c').'] '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX); }
        flash('success','Đăng nhập thành công.');
        $returnTo = trim((string)($_POST['return_to'] ?? ''));
        if ($user['role'] !== 'admin' && $returnTo !== '' && !str_starts_with($returnTo, '//') && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $returnTo)) {
            redirect(ltrim($returnTo, '/'));
        }
        redirect($user['role']==='admin'?'admin/dashboard':'');
    }
    public function logout(): never
    {
        if (!$this->verifyCsrf()) { security_log('csrf.logout', ['path' => '/dang-xuat']); flash('error','Không thể xác minh yêu cầu đăng xuất.'); redirect(''); }
        $_SESSION = []; session_regenerate_id(true); $_SESSION['_csrf'] = bin2hex(random_bytes(32)); $_SESSION['_last_activity'] = time(); flash('success','Bạn đã đăng xuất.'); redirect('');
    }
    public function forgot(): string { return $this->render('auth/forgot',['title'=>'Quên mật khẩu']); }
    public function forgotStore(): never
    {
        if (!$this->verifyCsrf()) { security_log('csrf.password_reset_request', ['path' => '/quen-mat-khau']); flash('error','Phiên biểu mẫu hết hạn.'); redirect('quen-mat-khau'); }
        if (!empty($_POST['website'] ?? '') || !security_rate_limit('password-reset', 5, 3600)) { security_log('password_reset.rate_limited', ['path' => '/quen-mat-khau']); flash('success','Nếu email đã đăng ký, hướng dẫn đặt lại mật khẩu sẽ được gửi trong ít phút.'); redirect('quen-mat-khau'); }
        $email=strtolower(trim((string)($_POST['email']??'')));
        if (filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $q=Database::connection()->prepare('SELECT id,name,email FROM users WHERE email=? AND status="active" LIMIT 1'); $q->execute([$email]); $user=$q->fetch();
            if ($user) {
                Database::connection()->exec("CREATE TABLE IF NOT EXISTS password_resets (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL,token_hash CHAR(64) NOT NULL,expires_at DATETIME NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_password_resets_email(email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $token=bin2hex(random_bytes(32)); $q=Database::connection()->prepare('DELETE FROM password_resets WHERE email=?'); $q->execute([$email]);
                $q=Database::connection()->prepare('INSERT INTO password_resets(email,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(), INTERVAL 60 MINUTE))'); $q->execute([$email,hash('sha256',$token)]);
                try { $this->sendResetMail($user,$token); } catch (Throwable $e) { @file_put_contents(dirname(__DIR__,2).'/storage/logs/mail.log','['.date('c').'] '.$e->getMessage().PHP_EOL,FILE_APPEND); }
            }
        }
        // Không tiết lộ email có tồn tại hay không.
        flash('success','Nếu email đã đăng ký, hướng dẫn đặt lại mật khẩu sẽ được gửi trong ít phút.'); redirect('quen-mat-khau');
    }
    private function sendResetMail(array $user,string $token): void
    {
        $mail=new PHPMailer(true); $mail->isSMTP(); $mail->Host=(string)($_ENV['MAIL_HOST']??'smtp.gmail.com'); $mail->SMTPAuth=true; $mail->Username=(string)($_ENV['MAIL_USERNAME']??''); $mail->Password=(string)($_ENV['MAIL_PASSWORD']??''); $mail->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS; $mail->Port=(int)($_ENV['MAIL_PORT']??587); $mail->CharSet='UTF-8';
        $mail->setFrom((string)($_ENV['MAIL_FROM_ADDRESS']??$mail->Username),(string)($_ENV['MAIL_FROM_NAME']??'Hương')); $mail->addAddress($user['email'],$user['name']); $link=url('dat-lai-mat-khau/'.$token); $mail->isHTML(true); $mail->Subject='Đặt lại mật khẩu tài khoản Hương';
        $mail->Body='<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:32px;color:#222"><h1 style="font-family:Georgia;color:#C9A96E">Hương</h1><h2>Đặt lại mật khẩu</h2><p>Xin chào '.htmlspecialchars($user['name'],ENT_QUOTES,'UTF-8').',</p><p>Nhấn nút bên dưới để tạo mật khẩu mới. Liên kết có hiệu lực trong 60 phút.</p><p><a href="'.htmlspecialchars($link,ENT_QUOTES,'UTF-8').'" style="display:inline-block;background:#C9A96E;color:#fff;padding:13px 22px;text-decoration:none">Đặt lại mật khẩu</a></p><p>Nếu bạn không yêu cầu, hãy bỏ qua email này.</p></div>';
        $mail->AltBody='Đặt lại mật khẩu tại: '.$link.' (hết hạn sau 60 phút)'; $mail->send();
    }
    public function reset(string $token): string
    {
        $q=Database::connection()->prepare('SELECT email FROM password_resets WHERE token_hash=? AND expires_at>NOW() LIMIT 1'); $q->execute([hash('sha256',$token)]); $row=$q->fetch();
        if (!$row) { flash('error','Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.'); redirect('quen-mat-khau'); }
        return $this->render('auth/reset',['title'=>'Tạo mật khẩu mới','token'=>$token]);
    }
    public function resetStore(string $token): never
    {
        if (!$this->verifyCsrf()) { security_log('csrf.password_reset', ['path' => '/dat-lai-mat-khau']); flash('error','Phiên biểu mẫu hết hạn.'); redirect('quen-mat-khau'); }
        if (!empty($_POST['website'] ?? '') || !security_rate_limit('password-reset-submit', 10, 3600)) { security_log('password_reset.submit_limited', ['path' => '/dat-lai-mat-khau']); flash('error','Bạn thao tác quá nhanh. Vui lòng thử lại sau.'); redirect('quen-mat-khau'); }
        $password=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirmation']??'');
        if (strlen($password)<8 || !preg_match('/[A-Za-z]/',$password) || !preg_match('/\d/',$password) || $password!==$confirm) { flash('error','Mật khẩu phải có ít nhất 8 ký tự gồm chữ và số, đồng thời hai ô phải khớp.'); redirect('dat-lai-mat-khau/'.$token); }
        $db=Database::connection(); $q=$db->prepare('SELECT email FROM password_resets WHERE token_hash=? AND expires_at>NOW() LIMIT 1'); $q->execute([hash('sha256',$token)]); $row=$q->fetch();
        if (!$row) { flash('error','Liên kết đã hết hạn.'); redirect('quen-mat-khau'); }
        $q=$db->prepare('UPDATE users SET password=? WHERE email=?'); $q->execute([password_hash($password,PASSWORD_DEFAULT),$row['email']]); $q=$db->prepare('DELETE FROM password_resets WHERE email=?'); $q->execute([$row['email']]); security_log('password_reset.success', ['path' => '/dat-lai-mat-khau', 'email_hash' => hash('sha256', (string)$row['email'])]);
        flash('success','Mật khẩu đã được cập nhật. Bạn có thể đăng nhập.'); redirect('dang-nhap');
    }
}
