<?php
declare(strict_types=1);

use App\Core\App;

function url(string $path = ''): string { if (preg_match('#^https?://#i', $path)) return $path; return rtrim((string)App::config('app.url'), '/') . ($path === '' ? '' : '/' . ltrim($path, '/')); }
function redirect(string $path, int $status = 302): never { header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : url($path)), true, $status); exit; }
function old(string $key, mixed $default = ''): mixed { return $_SESSION['_old'][$key] ?? $_POST[$key] ?? $default; }
function flash(string $key, mixed $value = null): mixed {
    if (func_num_args() > 1) { $_SESSION['_flash'][$key] = $value; return null; }
    $value = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $value;
}
function money_format_vnd(int|float|string|null $amount): string { return number_format((float)$amount, 0, ',', '.') . ' ₫'; }
function slugify(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim(strtolower($text), '-');
}
function upload_image(array $file, string $directory = 'products', int $maxBytes = 5242880): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if (($file['size'] ?? 0) > $maxBytes || !is_uploaded_file($file['tmp_name'] ?? '')) throw new RuntimeException('Ảnh không hợp lệ hoặc vượt quá 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WEBP.');
    $relative = trim($directory, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $root = dirname(__DIR__, 2) . '/public/uploads/' . trim($directory, '/');
    if (!is_dir($root) && !mkdir($root, 0775, true) && !is_dir($root)) throw new RuntimeException('Không thể tạo thư mục upload.');
    if (!move_uploaded_file($file['tmp_name'], $root . '/' . basename($relative))) throw new RuntimeException('Không thể lưu ảnh.');
    return generate_webp('uploads/' . $relative);
}

/** Lazily create a 300px thumbnail for a stored upload when a view needs one. */
function image_thumbnail_path(string $relativePath): string {
    try { return (new \App\Services\ImageService())->ensureThumbnail($relativePath); }
    catch (\Throwable) { return $relativePath; }
}

/** Convert a local public image to WebP once; safely fall back when GD is unavailable. */
function generate_webp(string $relativePath, int $quality = 82): string {
    if (preg_match('#^https?://#i', $relativePath)) return $relativePath;
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if ($relativePath === '' || preg_match('#(^|/)\.\.(/|$)#', $relativePath)) return $relativePath;
    $publicRoot = dirname(__DIR__, 2) . '/public/';
    $source = $publicRoot . $relativePath;
    if (!is_file($source) || strtolower(pathinfo($source, PATHINFO_EXTENSION)) === 'webp') return $relativePath;
    if (!function_exists('imagewebp')) return $relativePath;
    $info = @getimagesize($source);
    if (!$info || empty($info['mime'])) return $relativePath;
    $loader = match ($info['mime']) {
        'image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng',
        'image/gif' => 'imagecreatefromgif', 'image/webp' => 'imagecreatefromwebp', default => null,
    };
    if (!$loader || !function_exists($loader)) return $relativePath;
    $image = @$loader($source);
    if (!$image) return $relativePath;
    $target = preg_replace('/\.[^.]+$/', '.webp', $source);
    $relativeTarget = preg_replace('/\.[^.]+$/', '.webp', $relativePath);
    $ok = @imagewebp($image, $target, max(50, min(90, $quality)));
    imagedestroy($image);
    return $ok ? $relativeTarget : $relativePath;
}

/** Return responsive srcset URLs for an image when local GD can generate variants. */
function image_srcset(string $relativePath, array $widths = [320, 640, 960]): string {
    if (preg_match('#^https?://#i', $relativePath)) return '';
    $relativePath = generate_webp($relativePath);
    $safePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if ($safePath === '' || preg_match('#(^|/)\.\.(/|$)#', $safePath)) return '';
    $source = dirname(__DIR__, 2) . '/public/' . $safePath;
    if (!is_file($source) || !function_exists('imagewebp')) return '';
    $info = @getimagesize($source);
    if (!$info || empty($info[0]) || empty($info[1])) return '';
    $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
    $loader = match ($ext) { 'jpg', 'jpeg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp', default => null };
    if (!$loader || !function_exists($loader)) return '';
    $image = @$loader($source); if (!$image) return '';
    $items = [];
    foreach ($widths as $width) {
        $width = (int)$width; if ($width < 1 || $width >= $info[0]) continue;
        $height = (int)round($info[1] * $width / $info[0]);
        $variant = dirname($source) . '/' . pathinfo($source, PATHINFO_FILENAME) . '-' . $width . 'w.webp';
        if (!is_file($variant) || filemtime($variant) < filemtime($source)) {
            $canvas = imagecreatetruecolor($width, $height);
            imagealphablending($canvas, false); imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
            @imagewebp($canvas, $variant, 82); imagedestroy($canvas);
        }
        if (is_file($variant)) $items[] = url(str_replace(dirname(__DIR__, 2) . '/public/', '', $variant)) . ' ' . $width . 'w';
    }
    imagedestroy($image);
    return implode(', ', $items);
}

function image_dimensions(string $relativePath, int $fallbackWidth = 600, int $fallbackHeight = 750): array {
    if (preg_match('#^https?://#i', $relativePath)) return [$fallbackWidth, $fallbackHeight];
    $path = dirname(__DIR__, 2) . '/public/' . ltrim($relativePath, '/');
    $size = is_file($path) ? @getimagesize($path) : false;
    return $size ? [(int)$size[0], (int)$size[1]] : [$fallbackWidth, $fallbackHeight];
}

function paginate_links(array $pageData, string $baseUrl): string {
    $last = max(1, (int)($pageData['last_page'] ?? 1)); $current = max(1, (int)($pageData['page'] ?? 1));
    if ($last <= 1) return '';
    $html = '<nav class="pagination" aria-label="Phân trang">';
    for ($i = 1; $i <= $last; $i++) {
        $href = htmlspecialchars($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'page=' . $i, ENT_QUOTES, 'UTF-8');
        $html .= '<a' . ($i === $current ? ' class="active" aria-current="page"' : '') . ' href="' . $href . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }


/** Append structured security events without storing passwords, tokens, or raw request bodies. */
function security_log(string $event, array $context = []): void {
    $root = dirname(__DIR__, 2) . '/storage/logs';
    if (!is_dir($root)) @mkdir($root, 0775, true);
    $safe = ['event' => preg_replace('/[^a-zA-Z0-9_.-]/', '_', $event), 'time' => date('c'), 'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45)];
    foreach (['path','reason','email_hash','user_id','mime','size'] as $key) if (isset($context[$key]) && is_scalar($context[$key])) $safe[$key] = mb_substr((string)$context[$key], 0, 300);
    @file_put_contents($root . '/security.log', json_encode($safe, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/** Simple persistent IP/action throttle; lock file operations to avoid concurrent bypasses. */
function security_rate_limit(string $action, int $max, int $windowSeconds): bool {
    $dir = dirname(__DIR__, 2) . '/storage/logs/rate-limits';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return false;
    $key = hash('sha256', $action . '|' . (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $file = $dir . '/' . $key . '.json'; $fp = @fopen($file, 'c+'); if (!$fp) return false;
    flock($fp, LOCK_EX); $raw = stream_get_contents($fp); $data = json_decode($raw ?: '{}', true) ?: []; $now = time();
    if (($now - (int)($data['start'] ?? 0)) >= $windowSeconds) $data = ['start' => $now, 'count' => 0];
    $allowed = (int)($data['count'] ?? 0) < $max; if ($allowed) $data['count'] = (int)$data['count'] + 1;
    rewind($fp); ftruncate($fp, 0); fwrite($fp, json_encode($data)); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    return $allowed;
}

/** Sanitize editor HTML; prefer HTMLPurifier when installed, otherwise use a conservative allow-list. */
function sanitize_rich_text(string $html): string {
    if (class_exists('HTMLPurifier')) {
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,ul,ol,li,h2,h3,h4,blockquote,a[href|title],img[src|alt|width|height]');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        return (new \HTMLPurifier($config))->purify($html);
    }
    // No attributes are retained in fallback, preventing javascript: URLs and event handlers.
    $html = preg_replace('~<(script|style|iframe|object|embed|svg|math)[^>]*>.*?</\\1>~is', '', $html) ?? '';
    $html = strip_tags($html, '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><blockquote>');
    return preg_replace('/\\s+on[a-z]+\\s*=\\s*("[^"]*"|\'[^\']*\'|[^\\s>]+)/i', '', $html) ?? $html;
}
