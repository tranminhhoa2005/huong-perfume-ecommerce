<section class="account-hero">
  <div class="account-hero-copy"><span class="account-eyebrow"><i class="bi bi-flower1"></i> KHÔNG GIAN CỦA BẠN</span><h1>Tài khoản của tôi</h1><p>Một góc nhỏ để chăm sóc hồ sơ, theo dõi đơn hàng và lưu giữ những mùi hương yêu thích.</p></div>
  <div class="account-hero-mark" aria-hidden="true"><i class="bi bi-stars"></i></div>
</section>
<div class="container account-dashboard py-4">
  <?php require __DIR__.'/_nav.php'; ?>
  <section class="account-welcome-card">
    <div class="account-welcome-icon"><i class="bi bi-heart-fill"></i></div>
    <div class="account-welcome-copy"><span>Rất vui được gặp bạn</span><h2><?= e($user['name']??'Khách hàng') ?></h2><p><?= e($user['email']??'') ?></p></div>
    <a class="account-edit-link" href="<?= e(url('tai-khoan/ho-so')) ?>"><i class="bi bi-pencil-square"></i> Chỉnh sửa hồ sơ</a>
  </section>
  <div class="account-stat-grid">
    <article class="account-stat-card"><div class="account-stat-icon rose"><i class="bi bi-gem"></i></div><div><span>Điểm thưởng</span><strong><?= number_format((int)($user['loyalty_points']??0)) ?></strong><small>10.000 ₫ chi tiêu hợp lệ = 1 điểm</small></div></article>
    <article class="account-stat-card"><div class="account-stat-icon lilac"><i class="bi bi-award"></i></div><div><span>Hạng thành viên</span><strong class="account-stat-tier"><?= e($tier['name']) ?></strong><small><?php if($tier['next']): ?>Còn <?= e(money_format_vnd($tier['remaining'])) ?> để lên hạng<?php else: ?>Bạn đang ở hạng cao nhất<?php endif; ?></small></div></article>
    <article class="account-stat-card"><div class="account-stat-icon peach"><i class="bi bi-bag-heart"></i></div><div><span>Chi tiêu hoàn thành</span><strong class="account-stat-money"><?= e(money_format_vnd($spend)) ?></strong><small><?= (int)$orderCount ?> đơn hàng đã đặt</small></div></article>
    <article class="account-stat-card"><div class="account-stat-icon green"><i class="bi bi-heart"></i></div><div><span>Sản phẩm yêu thích</span><strong><?= (int)$wishlistCount ?></strong><small><a href="<?= e(url('tai-khoan/yeu-thich')) ?>">Xem danh sách yêu thích</a></small></div></article>
  </div>
  <section class="account-tier-panel"><div class="account-panel-heading"><div><span class="account-eyebrow">HUONG MEMBER CLUB</span><h2>Đặc quyền thành viên</h2></div><i class="bi bi-stars"></i></div><div class="account-tier-grid"><article><span class="account-tier-dot silver"></span><div><strong>Bạc</strong><p>Tổng chi tiêu dưới 5.000.000 ₫</p></div></article><article><span class="account-tier-dot gold"></span><div><strong>Vàng</strong><p>Từ 5.000.000 ₫ đến dưới 20.000.000 ₫</p></div></article><article><span class="account-tier-dot diamond"></span><div><strong>Kim cương</strong><p>Từ 20.000.000 ₫ trở lên</p></div></article></div></section>
  <?php if (strtolower((string)($_SESSION['user']['role']??$user['role']??'')) === 'admin'): ?>
  <a class="account-admin-shortcut" href="<?= e(url('admin')) ?>"><span class="account-admin-shortcut-icon"><i class="bi bi-speedometer2"></i></span><span><strong>Khu vực quản trị</strong><small>Mở Admin Dashboard để quản lý cửa hàng Hương</small></span><i class="bi bi-arrow-up-right-circle account-admin-arrow"></i></a>
  <?php endif; ?>
</div>
