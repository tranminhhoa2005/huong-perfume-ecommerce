<link rel="stylesheet" href="<?= e(url('assets/css/blog.css').'?v=20261029blog1') ?>">
<div class="container py-5 blog-page">
<nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url()) ?>">Trang chủ</a></li><li class="breadcrumb-item active">Blog</li></ol></nav>
<header class="blog-hero"><p class="eyebrow">THE SCENT JOURNAL</p><h1>Blog mùi hương</h1><p>Câu chuyện, kiến thức và cảm hứng để bạn tìm được mùi hương của riêng mình.</p></header>
<?php if (!$posts): ?>
<div class="alert alert-light text-center">Bài viết đang được cập nhật.</div>
<?php else:
 $featured = array_shift($posts);
 $fmt = static fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
?>
<article class="blog-featured">
 <a class="blog-media" href="<?= e(url('blog/'.$featured['slug'])) ?>" tabindex="-1" aria-hidden="true">
  <?php if ($featured['cover_image']): ?><img src="<?= e(url($featured['cover_image'])) ?>" alt="<?= e($featured['title']) ?>" width="1200" height="750" fetchpriority="high"><?php else: ?><span class="blog-ph"><i class="bi bi-flower1"></i></span><?php endif; ?>
 </a>
 <div class="blog-featured-body">
  <span class="blog-tag">Mới nhất</span>
  <span class="blog-date"><?= e($fmt($featured['published_at'])) ?></span>
  <h2><a href="<?= e(url('blog/'.$featured['slug'])) ?>"><?= e($featured['title']) ?></a></h2>
  <p class="blog-excerpt"><?= e($featured['excerpt'] ?: '') ?></p>
  <a class="blog-more" href="<?= e(url('blog/'.$featured['slug'])) ?>">Đọc bài viết →</a>
 </div>
</article>
<?php if ($posts): ?>
<div class="blog-grid">
<?php foreach ($posts as $post): ?>
 <article class="blog-card">
  <a class="blog-media" href="<?= e(url('blog/'.$post['slug'])) ?>" tabindex="-1" aria-hidden="true">
   <?php if ($post['cover_image']): ?><img src="<?= e(url($post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" width="800" height="600" loading="lazy" decoding="async"><?php else: ?><span class="blog-ph"><i class="bi bi-flower1"></i></span><?php endif; ?>
  </a>
  <div class="blog-card-body">
   <span class="blog-date"><?= e($fmt($post['published_at'])) ?></span>
   <h2><a href="<?= e(url('blog/'.$post['slug'])) ?>"><?= e($post['title']) ?></a></h2>
   <p class="blog-excerpt"><?= e($post['excerpt'] ?: '') ?></p>
   <a class="blog-more" href="<?= e(url('blog/'.$post['slug'])) ?>">Đọc tiếp →</a>
  </div>
 </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
</div>
