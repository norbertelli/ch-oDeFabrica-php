<?php
declare(strict_types=1);

namespace App;

/**
 * Router minimalista com suporte a parâmetros de rota: /clientes/{id}
 */
final class Router
{
    /**
     * @var list<array{method:string, regex:string, keys:list<string>, handler:callable}>
     */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        $keys = [];
        $regex = preg_replace_callback(
            '/\{(\w+)\}/',
            static function (array $match) use (&$keys): string {
                $keys[] = $match[1];
                return '([^/]+)';
            },
            $pattern
        );

        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'keys'    => $keys,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $uri, $matches)) {
                continue;
            }

            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            array_shift($matches);
            $params = [];
            foreach ($route['keys'] as $index => $key) {
                $params[$key] = $matches[$index] ?? null;
            }

            ($route['handler'])(...array_values($params));
            return;
        }

        Response::json(
            ['detail' => $pathMatched ? 'Método não permitido para esta rota.' : 'Rota não encontrada.'],
            $pathMatched ? 405 : 404
        );
    }
}
