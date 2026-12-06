<link rel="stylesheet" href="<?= e(url('assets/css/brands.css').'?v=20261029brand1') ?>">
<?php
$logoOf = static function (array $b): string {
  return !empty($b['logo']) ? '<img src="'.e(url($b['logo'])).'" alt="'.e($b['name']).'" width="360" height="180" loading="lazy" decoding="async">' : '<span class="brand-monogram">'.e(mb_strtoupper(mb_substr((string)$b['name'],0,2))).'</span>';
};
?><div class="container py-5 brands-page">
<nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url()) ?>">Trang chủ</a></li><li class="breadcrumb-item"><a href="<?= e(url('thuong-hieu')) ?>">Thương hiệu</a></li><li class="breadcrumb-item active"><?= e($brand['name']) ?></li></ol></nav>
<section class="brand-detail-hero">
 <div class="brand-logo-box"><?= $logoOf($brand) ?></div>
 <div>
  <div class="brand-meta"><?php if (!empty($brand['country'])): ?><span class="brand-country"><?= e($brand['country']) ?></span><?php endif; ?><span><?= (int)$productCount ?> sản phẩm</span></div>
  <h1><?= e($brand['name']) ?></h1>
  <p><?= e($brand['description'] ?: 'Thương hiệu nước hoa được tuyển chọn tại Hương.') ?></p>
  <div class="brand-detail-actions"><a class="btn btn-dark rounded-pill px-4" href="<?= e(url('san-pham?brand[]='.(int)$brand['id'])) ?>">Xem tất cả sản phẩm</a><a class="btn btn-outline-dark rounded-pill px-4" href="<?= e(url('lien-he')) ?>">Nhờ Hương tư vấn</a></div>
 </div>
</section>
<div class="brand-section-title"><h2>Sản phẩm của <?= e($brand['name']) ?></h2></div>
<?php if (!$products): ?>
 <p class="brand-empty">Sản phẩm của thương hiệu này đang được cập nhật.</p>
<?php else: ?>
 <div class="product-grid"><?php foreach ($products as $product): require dirname(__DIR__).'/partials/product-card.php'; endforeach; ?></div>
<?php endif; ?>
<?php if (!empty($others)): ?>
<div class="brand-section-title mt-5"><h2>Thương hiệu khác</h2><a href="<?= e(url('thuong-hieu')) ?>">Xem tất cả →</a></div>
<div class="brand-others"><?php foreach ($others as $o): ?><a href="<?= e(url('thuong-hieu/'.rawurlencode($o['slug']))) ?>" title="<?= e($o['name']) ?>"><?= $logoOf($o) ?></a><?php endforeach; ?></div>
<?php endif; ?>
</div>
