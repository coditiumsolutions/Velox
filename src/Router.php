<?php

declare(strict_types=1);

namespace Velox;

final class Router
{
    /** @var array<string, array<int, array{pattern:string,handler:callable}>> */
    private array $routes = [];

    public function get(string $path, callable $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): self
    {
        $normalized = $this->normalize($path);
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[strtoupper($method)][] = [
            'pattern' => $pattern,
            'handler' => $handler,
        ];

        return $this;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = $this->normalize($path);
        $method = strtoupper($method);

        foreach ($this->routes[$method] ?? [] as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $params = array_filter(
                $matches,
                static fn($key) => !is_int($key),
                ARRAY_FILTER_USE_KEY
            );

            $handler = $route['handler'];
            $handler(...array_values($params));
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Not Found'], 'layouts/public');
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
