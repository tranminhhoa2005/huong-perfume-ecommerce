<?php
declare(strict_types=1);
namespace App\Core;

/** Cache file an toàn cho dữ liệu công khai; TTL mặc định 1 giờ. */
final class FileCache
{
    public static function remember(string $key, int $ttl, callable $loader): mixed
    {
        $dir = dirname(__DIR__, 2) . '/storage/cache';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return $loader();
        }
        $file = $dir . '/' . hash('sha256', $key) . '.cache';
        if (is_file($file) && (filemtime($file) ?: 0) + $ttl >= time()) {
            $value = @unserialize((string)file_get_contents($file), ['allowed_classes' => false]);
            if ($value !== false || file_get_contents($file) === serialize(false)) return $value;
        }
        $value = $loader();
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, serialize($value), LOCK_EX) !== false) @rename($tmp, $file);
        return $value;
    }

    public static function forget(string $key): void
    {
        $file = dirname(__DIR__, 2) . '/storage/cache/' . hash('sha256', $key) . '.cache';
        if (is_file($file)) @unlink($file);
    }
}
