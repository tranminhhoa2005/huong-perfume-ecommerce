<link rel="stylesheet" href="<?= e(url('assets/css/blog.css').'?v=20261029blog1') ?>">
<div class="container py-5 blog-page"><nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url()) ?>">Trang chủ</a></li><li class="breadcrumb-item"><a href="<?= e(url('blog')) ?>">Blog</a></li><li class="breadcrumb-item active"><?= e($post['title']) ?></li></ol></nav><article class="row justify-content-center"><div class="col-lg-9"><?php if(!empty($structuredData)): ?><script type="application/ld+json"><?= json_encode($structuredData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><?php endif; ?><?php $breadcrumbSchema=['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Trang chủ','item'=>url('')],['@type'=>'ListItem','position'=>2,'name'=>'Blog','item'=>url('blog')],['@type'=>'ListItem','position'=>3,'name'=>$post['title'],'item'=>url('blog/'.$post['slug'])]]]; ?><script type="application/ld+json"><?= json_encode($breadcrumbSchema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><?php
$plain = trim(strip_tags((string)$post['content']));
$wordList = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$readMinutes = max(1, (int)ceil(count($wordList) / 200));
$blocks = preg_split('/\R{2,}/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
?>
<header class="blog-article-head text-center"><p class="eyebrow">THE SCENT JOURNAL</p><h1><?= e($post['title']) ?></h1>
<div class="blog-meta"><span><?= e($post['author_name'] ?: 'Hương') ?></span><span><?= e($post['published_at'] ? date('d/m/Y', strtotime((string)$post['published_at'])) : '') ?></span><span><?= (int)$readMinutes ?> phút đọc</span></div></header>
<?php if ($post['cover_image']): ?><figure class="blog-cover"><img src="<?= e(url($post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" width="1200" height="675" fetchpriority="high"></figure><?php endif; ?>
<?php if ($post['excerpt']): ?><p class="blog-lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
<div class="blog-content">
<?php foreach ($blocks as $block): $t = trim($block);
 if ($t === '') continue;
 $isHeading = mb_strlen($t) <= 90 && !str_contains($t, "\n") && !preg_match('/[.!?…:;,"”)]$/u', $t);
 if ($isHeading): ?><h2><?= e($t) ?></h2>
 <?php else: ?><p><?= nl2br(e($t)) ?></p>
 <?php endif; endforeach; ?>
</div>
<div class="blog-article-foot"><a class="blog-back" href="<?= e(url('blog')) ?>">← Quay lại blog</a><a class="blog-more" href="<?= e(url('san-pham')) ?>">Khám phá nước hoa →</a></div>
</div></article>
<?php if (!empty($related)): ?>
<section class="blog-related"><h2>Có thể bạn cũng thích</h2><div class="blog-grid">
<?php foreach ($related as $r): ?>
 <article class="blog-card">
  <a class="blog-media" href="<?= e(url('blog/'.$r['slug'])) ?>" tabindex="-1" aria-hidden="true"><?php if ($r['cover_image']): ?><img src="<?= e(url($r['cover_image'])) ?>" alt="<?= e($r['title']) ?>" width="800" height="600" loading="lazy" decoding="async"><?php else: ?><span class="blog-ph"><i class="bi bi-flower1"></i></span><?php endif; ?></a>
  <div class="blog-card-body"><span class="blog-date"><?= e($r['published_at'] ? date('d/m/Y', strtotime((string)$r['published_at'])) : '') ?></span><h2><a href="<?= e(url('blog/'.$r['slug'])) ?>"><?= e($r['title']) ?></a></h2><p class="blog-excerpt"><?= e($r['excerpt'] ?: '') ?></p><a class="blog-more" href="<?= e(url('blog/'.$r['slug'])) ?>">Đọc tiếp →</a></div>
 </article>
<?php endforeach; ?>
</div></section>
<?php endif; ?>
</div>
