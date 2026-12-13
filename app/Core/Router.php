<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router. Patterns support {name} segments:
 *   $router->get('/trip/{id}', [TripController::class, 'show']);
 */
final class Router
{
    /** @var array<string, array<int, array{0:string,1:callable|array}>> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable|array $handler): void
    {
        $this->routes[$method][] = [$pattern, $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = '/' . trim((string) parse_url($uri, PHP_URL_PATH), '/');
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        foreach ($this->routes[$method] ?? [] as [$pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '$#';
            if (preg_match($regex, $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->call($handler, $params);
                return;
            }
        }

        if ($method === 'GET' && \App\Repos\Redirects::follow($path)) {
            return; // this address moved
        }
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }

    private function call(callable|array $handler, array $params): void
    {
        if (is_array($handler) && is_string($handler[0])) {
            $handler = [new $handler[0](), $handler[1]];
        }
        $handler(...$params);
    }
}
