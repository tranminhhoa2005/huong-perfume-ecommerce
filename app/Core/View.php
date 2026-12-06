<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    private static array $sections = [];
    private static ?string $activeSection = null;

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $root = dirname(__DIR__) . '/Views/';
        $file = $root . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) throw new \RuntimeException("Không tìm thấy view: {$view}");
        extract($data, EXTR_SKIP);
        ob_start(); require $file; $content = ob_get_clean();
        if ($layout === null) return self::secureForms($content);
        $layoutFile = $root . str_replace('.', '/', $layout) . '.php';
        if (!is_file($layoutFile)) return $content;
        ob_start(); require $layoutFile; return self::secureForms(ob_get_clean());
    }

    private static function secureForms(string $html): string
    {
        $token = htmlspecialchars((string)($_SESSION['_csrf'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // Add a CSRF field only when a POST form does not already contain one.
        $html = preg_replace_callback('~<form\b(?=[^>]*\bmethod\s*=\s*(["\']?)post\1)[^>]*>~i', static function ($m) use ($token) {
            $tag = $m[0];
            $hidden = preg_match('~name=["\']_token["\']~i', $tag) ? '' : '<input type="hidden" name="_token" value="' . $token . '">';
            if (preg_match('~action=["\'][^"\']*(?:dang-ky|quen-mat-khau|dat-lai-mat-khau)[^"\']*["\']~i', $tag) && !preg_match('~name=["\']website["\']~i', $tag)) {
                $hidden .= '<div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden"><label>Để trống ô này<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
            }
            return $tag . $hidden;
        }, $html) ?? $html;
        return $html;
    }

    public static function section(string $name, ?string $content = null): ?string
    {
        if ($content !== null) self::$sections[$name] = $content;
        return self::$sections[$name] ?? null;
    }
    public static function start(string $name): void { self::$activeSection = $name; ob_start(); }
    public static function end(): void
    {
        if (self::$activeSection !== null) self::section(self::$activeSection, ob_get_clean());
        self::$activeSection = null;
    }
    public static function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    public static function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
    public static function route(string $name, array $params = []): string
    {
        global $router;
        return $router instanceof Router ? $router->url($name, $params) : url($name);
    }
}
