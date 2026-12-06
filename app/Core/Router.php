<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private string $prefix = '';
    private array $groupMiddleware = [];

    public function get(string $path, callable|array $handler, array $middleware = [], ?string $name = null): self { return $this->add('GET', $path, $handler, $middleware, $name); }
    public function post(string $path, callable|array $handler, array $middleware = [], ?string $name = null): self { return $this->add('POST', $path, $handler, $middleware, $name); }
    public function put(string $path, callable|array $handler, array $middleware = [], ?string $name = null): self { return $this->add('PUT', $path, $handler, $middleware, $name); }
    public function delete(string $path, callable|array $handler, array $middleware = [], ?string $name = null): self { return $this->add('DELETE', $path, $handler, $middleware, $name); }

    private function add(string $method, string $path, callable|array $handler, array $middleware, ?string $name): self
    {
        $full = '/' . trim($this->prefix . '/' . trim($path, '/'), '/');
        if ($full === '//') $full = '/';
        $this->routes[] = ['method' => $method, 'full' => $full, 'handler' => $handler, 'middleware' => array_merge($this->groupMiddleware, $middleware), 'name' => $name];
        return $this;
    }

    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $oldPrefix = $this->prefix; $oldMiddleware = $this->groupMiddleware;
        $this->prefix = trim($oldPrefix . '/' . trim($prefix, '/'), '/');
        $this->groupMiddleware = array_merge($oldMiddleware, $middleware);
        $callback($this);
        $this->prefix = $oldPrefix; $this->groupMiddleware = $oldMiddleware;
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $candidate = strtoupper((string)$_POST['_method']);
            if (in_array($candidate, ['PUT', 'DELETE'], true)) $method = $candidate;
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = parse_url((string)App::config('app.url'), PHP_URL_PATH) ?: '';
        if ($base !== '' && str_starts_with($uri, rtrim($base, '/') . '/')) $uri = substr($uri, strlen(rtrim($base, '/')));
        elseif ($base !== '' && $uri === rtrim($base, '/')) $uri = '/';
        $uri = '/' . trim(rawurldecode($uri), '/');
        if ($uri === '//') $uri = '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $names = [];
            $quoted = preg_quote($route['full'], '#');
            $patternBody = preg_replace_callback('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/', static function ($m) use (&$names) {
                $names[] = $m[1];
                return '([^/]+)';
            }, $quoted);
            $pattern = '#^' . $patternBody . '$#';
            if (!preg_match($pattern, $uri, $matches)) continue;
            array_shift($matches); $params = [];
            foreach ($names as $i => $name) $params[$name] = $matches[$i] ?? '';
            if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!is_string($token) || empty($_SESSION['_csrf']) || !hash_equals((string)$_SESSION['_csrf'], $token)) {
                    http_response_code(419); header('Content-Type: text/plain; charset=utf-8');
                    if (function_exists('security_log')) security_log('csrf.rejected', ['path' => $uri, 'method' => $method]);
                    echo '419 - Phiên làm việc hết hạn. Hãy tải lại trang.'; return;
                }
            }
            foreach ($route['middleware'] as $middleware) {
                $instance = is_string($middleware) ? new $middleware() : $middleware;
                if (!$instance->handle()) return;
            }
            $handler = $route['handler'];
            if (is_array($handler) && is_string($handler[0])) $handler[0] = new $handler[0]();
            echo (string)call_user_func($handler, ...array_values($params));
            return;
        }
        http_response_code(404);
        echo '404 - Không tìm thấy trang.';
    }

    public function url(string $name, array $params = []): string
    {
        foreach ($this->routes as $r) if ($r['name'] === $name) {
            $path = $r['full'];
            foreach ($params as $k => $v) $path = str_replace('{' . $k . '}', rawurlencode((string)$v), $path);
            return rtrim((string)App::config('app.url'), '/') . $path;
        }
        throw new \InvalidArgumentException("Route chưa được đặt tên: {$name}");
    }
}
