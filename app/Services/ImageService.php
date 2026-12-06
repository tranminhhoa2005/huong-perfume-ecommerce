<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Secure image ingestion: validate bytes, decode/re-encode, resize and keep paths under public/uploads. */
final class ImageService
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private string $publicRoot;

    public function __construct(?string $publicRoot = null)
    {
        $this->publicRoot = rtrim($publicRoot ?? dirname(__DIR__, 2) . '/public', DIRECTORY_SEPARATOR);
    }

    /** Validate a real PHP upload. MIME from the browser/filename is never trusted. */
    public function validateUploadedFile(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Tải ảnh lên thất bại.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }
        return $this->inspectPath($tmp, (int)($file['size'] ?? 0));
    }

    /** Public for deterministic security tests; production upload still requires is_uploaded_file(). */
    public function inspectPath(string $path, ?int $declaredSize = null): array
    {
        if (!is_file($path) || !is_readable($path)) throw new RuntimeException('Không đọc được tệp ảnh.');
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES || ($declaredSize !== null && $declaredSize > self::MAX_BYTES)) {
            throw new RuntimeException('Ảnh phải có dung lượng tối đa 5 MB.');
        }
        if (!class_exists(\finfo::class)) throw new RuntimeException('PHP Fileinfo chưa được bật.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowed = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WEBP hợp lệ.');
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD chưa được bật để xử lý ảnh.');
        }
        $bytes = file_get_contents($path);
        if ($bytes === false || $bytes === '') throw new RuntimeException('Không đọc được dữ liệu ảnh.');
        // Reject common active-content markers in addition to decoding and re-encoding pixels.
        if (preg_match('/<\?(?:php|=)|<script\b/i', $bytes)) throw new RuntimeException('Ảnh có dấu hiệu chứa nội dung nhúng không an toàn (polyglot).');
        $image = @imagecreatefromstring($bytes);
        if (!$image) throw new RuntimeException('Nội dung tệp không phải ảnh hợp lệ.');
        $width = imagesx($image); $height = imagesy($image);
        imagedestroy($image);
        $info = @getimagesize($path);
        if (!$info || ($info['mime'] ?? '') !== $mime || (int)$info[0] !== $width || (int)$info[1] !== $height || $width < 1 || $height < 1 || $width > 12000 || $height > 12000 || ($width * $height) > 40000000) {
            throw new RuntimeException('Kích thước hoặc định dạng ảnh không hợp lệ.');
        }
        // Re-encoding decoded pixels (rather than copying original bytes) strips EXIF/metadata
        // and prevents appended PHP/HTML payloads from surviving as a polyglot file.
        return ['mime' => $mime, 'format' => $allowed[$mime], 'width' => $width, 'height' => $height, 'size' => $size];
    }

    /** @return array{main:string,thumb:string,medium:string,large:string,uuid:string} paths relative to public/ */
    public function storeUploaded(array $file, string $folder = 'products'): array
    {
        $meta = $this->validateUploadedFile($file);
        return $this->process($file['tmp_name'], $meta, $folder);
    }

    private function process(string $sourcePath, array $meta, string $folder): array
    {
        $folder = trim(str_replace('\\', '/', $folder), '/');
        if ($folder === '' || preg_match('#(^|/)\.\.(/|$)#', $folder) || !preg_match('#^[a-zA-Z0-9/_-]+$#', $folder)) throw new RuntimeException('Thư mục ảnh không hợp lệ.');
        $bytes = file_get_contents($sourcePath); $src = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (!$src) throw new RuntimeException('Không thể giải mã ảnh.');
        $directory = $this->publicRoot . '/uploads/' . $folder;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) { imagedestroy($src); throw new RuntimeException('Không tạo được thư mục lưu ảnh.'); }
        $uuid = bin2hex(random_bytes(16));
        $webp = function_exists('imagewebp');
        $ext = $webp ? 'webp' : 'jpg';
        $result = ['uuid' => $uuid];
        foreach (['thumb' => 300, 'medium' => 800, 'large' => 1600] as $variant => $maxWidth) {
            $scale = min(1, $maxWidth / max(imagesx($src), imagesy($src)));
            $w = max(1, (int)round(imagesx($src) * $scale)); $h = max(1, (int)round(imagesy($src) * $scale));
            $dst = imagecreatetruecolor($w, $h);
            // JPEG fallback has a white background; WebP keeps PNG alpha.
            if ($webp && in_array($meta['mime'], ['image/png','image/webp'], true)) { imagealphablending($dst, false); imagesavealpha($dst, true); $clear = imagecolorallocatealpha($dst, 0, 0, 0, 127); imagefill($dst, 0, 0, $clear); }
            else { $white = imagecolorallocate($dst, 255, 255, 255); imagefill($dst, 0, 0, $white); }
            if (!imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src))) { imagedestroy($dst); imagedestroy($src); throw new RuntimeException('Không resize được ảnh.'); }
            $filename = $uuid . '-' . $variant . '.' . $ext; $target = $directory . '/' . $filename;
            $ok = $webp ? @imagewebp($dst, $target, 82) : @imagejpeg($dst, $target, 86);
            imagedestroy($dst);
            if (!$ok) { imagedestroy($src); $this->deletePaths(array_values($result)); throw new RuntimeException('Không lưu được ảnh đã xử lý.'); }
            $result[$variant] = 'uploads/' . $folder . '/' . $filename;
        }
        imagedestroy($src);
        $result['main'] = $result['large'];
        return $result;
    }

    /** Remove only files whose resolved path remains inside this project's public/uploads tree. */
    public function deletePaths(array $relativePaths): void
    {
        $uploadsRoot = realpath($this->publicRoot . '/uploads');
        if ($uploadsRoot === false) return;
        foreach ($relativePaths as $relative) {
            $relative = ltrim(str_replace('\\', '/', (string)$relative), '/');
            if ($relative === '' || preg_match('#(^|/)\.\.(/|$)#', $relative) || !str_starts_with($relative, 'uploads/')) continue;
            $candidate = $this->publicRoot . '/' . $relative;
            $parent = realpath(dirname($candidate));
            if ($parent === false || !str_starts_with($parent . DIRECTORY_SEPARATOR, $uploadsRoot . DIRECTORY_SEPARATOR)) continue;
            if (is_file($candidate) && !is_link($candidate)) @unlink($candidate);
        }
    }


    /** Lazily create a missing thumbnail for legacy uploads; returns the original path on failure. */
    public function ensureThumbnail(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($relativePath, 'uploads/') || preg_match('#(^|/)\.\.(/|$)#', $relativePath)) return $relativePath;
        $full = $this->publicRoot . '/' . $relativePath;
        if (!is_file($full)) return $relativePath;
        $dir = dirname($relativePath); $base = pathinfo($relativePath, PATHINFO_FILENAME);
        $base = preg_replace('/-(?:thumb|medium|large)$/', '', $base) ?? $base;
        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        $relativeThumb = $dir . '/' . $base . '-thumb.' . $ext; $target = $this->publicRoot . '/' . $relativeThumb;
        if (is_file($target)) return $relativeThumb;
        $bytes = @file_get_contents($full); $src = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (!$src) return $relativePath;
        $scale = min(1, 300 / max(imagesx($src), imagesy($src)));
        $w = max(1, (int)round(imagesx($src) * $scale)); $h = max(1, (int)round(imagesy($src) * $scale));
        $dst = imagecreatetruecolor($w, $h); $white = imagecolorallocate($dst, 255, 255, 255); imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        $ok = $ext === 'webp' ? @imagewebp($dst, $target, 82) : @imagejpeg($dst, $target, 86);
        imagedestroy($dst); imagedestroy($src);
        return $ok ? $relativeThumb : $relativePath;
    }

    /** Delete a stored image and its generated size variants, without touching other upload folders. */
    public function deleteImageFamily(string $relativePath): void
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($relativePath, 'uploads/') || preg_match('#(^|/)\.\.(/|$)#', $relativePath)) return;
        $full = $this->publicRoot . '/' . $relativePath;
        $dir = dirname($relativePath); $base = pathinfo($relativePath, PATHINFO_FILENAME);
        $base = preg_replace('/-(?:thumb|medium|large)$/', '', $base) ?? $base;
        $paths = [$relativePath];
        // Handles current uuid-{thumb,medium,large}.webp/jpg names and legacy same-name thumbs.
        foreach (['webp','jpg','jpeg','png'] as $ext) {
            foreach (['thumb','medium','large'] as $variant) $paths[] = $dir . '/' . $base . '-' . $variant . '.' . $ext;
            $paths[] = $dir . '/thumbs/' . $base . '.' . $ext;
            $paths[] = $dir . '/' . $base . '.' . $ext;
        }
        $this->deletePaths(array_unique($paths));
    }
}
