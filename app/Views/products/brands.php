<link rel="stylesheet" href="<?= e(url('assets/css/brands.css').'?v=20261029brand1') ?>">
<?php
$logoOf = static function (array $b): string {
  return !empty($b['logo']) ? '<img src="'.e(url($b['logo'])).'" alt="'.e($b['name']).'" width="360" height="180" loading="lazy" decoding="async">' : '<span class="brand-monogram">'.e(mb_strtoupper(mb_substr((string)$b['name'],0,2))).'</span>';
};
?><div class="container py-5 brands-page">
<nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url()) ?>">Trang chủ</a></li><li class="breadcrumb-item active">Thương hiệu</li></ol></nav>
<header class="brands-hero"><p class="eyebrow">THE HOUSES WE LOVE</p><h1>Thương hiệu</h1><p>Những nhà hương được Hương tuyển chọn kỹ lưỡng, mỗi nơi một phong cách và một câu chuyện riêng.</p></header>
<?php if (!$brands): ?>
 <p class="brand-empty">Chưa có thương hiệu nào.</p>
<?php else:
 $totalProducts = array_sum(array_map(static fn($b) => (int)$b['product_count'], $brands));
 $countries = [];
 foreach ($brands as $b) { $c = trim((string)($b['country'] ?? '')); if ($c !== '') $countries[$c] = true; }
 $countries = array_keys($countries);
?>
<div class="brand-stats">
 <div class="brand-stat"><strong><?= count($brands) ?></strong><span>Thương hiệu</span></div>
 <div class="brand-stat"><strong><?= (int)$totalProducts ?></strong><span>Sản phẩm</span></div>
 <div class="brand-stat"><strong><?= count($countries) ?></strong><span>Quốc gia</span></div>
</div>
<div class="brand-toolbar">
 <label class="brand-search"><i class="bi bi-search"></i><input type="search" id="brandSearch" placeholder="Tìm thương hiệu..." autocomplete="off" aria-label="Tìm thương hiệu"></label>
 <?php if (count($countries) > 1): ?>
 <div class="brand-chips" role="group" aria-label="Lọc theo quốc gia">
  <button type="button" class="brand-chip is-active" data-chip="all">Tất cả</button>
  <?php foreach ($countries as $c): ?><button type="button" class="brand-chip" data-chip="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
 </div>
 <?php endif; ?>
</div>
<div class="brand-list" id="brandList">
<?php foreach ($brands as $brand): ?>
 <div class="brand-card-wrap" data-name="<?= e(mb_strtolower((string)$brand['name'])) ?>" data-country="<?= e((string)($brand['country'] ?? '')) ?>">
  <a class="brand-card" href="<?= e(url('thuong-hieu/'.rawurlencode($brand['slug']))) ?>">
   <div class="brand-logo-box"><?= $logoOf($brand) ?></div>
   <div class="brand-card-body">
    <h2><?= e($brand['name']) ?></h2>
    <div class="brand-meta"><?php if (!empty($brand['country'])): ?><span class="brand-country"><?= e($brand['country']) ?></span><?php endif; ?><span><?= (int)$brand['product_count'] ?> sản phẩm</span></div>
    <?php if (!empty($brand['description'])): ?><p class="brand-desc"><?= e($brand['description']) ?></p><?php endif; ?>
    <span class="brand-cta">Khám phá bộ sưu tập →</span>
   </div>
  </a>
 </div>
<?php endforeach; ?>
</div>
<p class="brand-empty" id="brandEmpty" hidden>Không tìm thấy thương hiệu phù hợp.</p>

<section class="brand-promises" aria-label="Cam kết của Hương">
 <div class="brand-promise"><i class="bi bi-patch-check"></i><h3>Tuyển chọn kỹ lưỡng</h3><p>Chỉ giới thiệu những nhà hương Hương thật sự yêu thích.</p></div>
 <div class="brand-promise"><i class="bi bi-gift"></i><h3>Đóng gói tinh tế</h3><p>Sẵn sàng để tặng, kèm lời nhắn nếu bạn muốn.</p></div>
 <div class="brand-promise"><i class="bi bi-chat-heart"></i><h3>Tư vấn tận tâm</h3><p>Không biết chọn mùi nào? Hương luôn sẵn lòng gợi ý.</p></div>
</section>
<section class="brand-band"><h2>Chưa thấy hãng bạn yêu?</h2><p>Hãy cho Hương biết thương hiệu bạn đang tìm, Hương sẽ cố gắng mang về.</p><a class="btn btn-dark rounded-pill px-4" href="<?= e(url('lien-he')) ?>">Gửi yêu cầu cho Hương</a></section>
<script>
(function(){
 var q=document.getElementById('brandSearch'),cards=document.querySelectorAll('.brand-card-wrap'),chips=document.querySelectorAll('[data-chip]'),empty=document.getElementById('brandEmpty'),country='all';
 function apply(){var t=(q.value||'').trim().toLowerCase(),n=0;cards.forEach(function(el){var ok=(country==='all'||el.getAttribute('data-country')===country)&&(!t||el.getAttribute('data-name').indexOf(t)>-1);el.hidden=!ok;if(ok)n++;});empty.hidden=n>0;}
 q.addEventListener('input',apply);
 chips.forEach(function(c){c.addEventListener('click',function(){country=c.getAttribute('data-chip');chips.forEach(function(x){x.classList.toggle('is-active',x===c);});apply();});});
})();
</script>
<?php endif; ?>
</div>
