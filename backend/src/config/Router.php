<?php

namespace App\Config;

use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\Response;


class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler, array $options = []): void
    {
        $this->addRoute('GET', $path, $handler, $options);
    }

    public function post(string $path, callable $handler, array $options = []): void
    {
        $this->addRoute('POST', $path, $handler, $options);
    }

    public function put(string $path, callable $handler, array $options = []): void
    {
        $this->addRoute('PUT', $path, $handler, $options);
    }

    public function delete(string $path, callable $handler, array $options = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $options);
    }

    private function addRoute(string $method, string $path, callable $handler, array $options): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => trim($path, '/'),
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = trim(parse_url($uri, PHP_URL_PATH) ?? '', '/');
        $path = $this->stripBasePath($path);
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->matchPath($route['path'], $path);
            if ($params === null) {
                continue;
            }

            $authUser = [];
            $options = $route['options'];

            if (!empty($options['auth']) || !empty($options['roles'])) {
                $authUser = AuthMiddleware::handle();
            }

            if (!empty($options['roles'])) {
                RoleMiddleware::handle($authUser, $options['roles']);
            }

            ($route['handler'])($authUser, ...array_values($params));
            return;
        }

        Response::notFound('Route not found');
    }

    
    private function stripBasePath(string $path): string
    {
        $scriptDir = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if ($scriptDir !== '' && str_starts_with($path, $scriptDir)) {
            $path = trim(substr($path, strlen($scriptDir)), '/');
        }

        return $path;
    }

    private function matchPath(string $routePath, string $requestPath): ?array
    {
        $routeParts = $routePath === '' ? [] : explode('/', $routePath);
        $requestParts = $requestPath === '' ? [] : explode('/', $requestPath);

        if (count($routeParts) !== count($requestParts)) {
            return null;
        }

        $params = [];

        foreach ($routeParts as $i => $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $params[substr($part, 1, -1)] = $requestParts[$i];
            } elseif ($part !== $requestParts[$i]) {
                return null;
            }
        }

        return $params;
    }
}
