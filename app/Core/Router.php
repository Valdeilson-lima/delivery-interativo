<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /**
     * @var array<string, array<string, array{0: class-string, 1: string}|callable>>
     */
    private array $routes = [];

    /**
     * @var array<string, list<array{regex: string, action: array{0: class-string, 1: string}|callable}>>
     */
    private array $dynamicRoutes = [];

    /**
     * @param array{0: class-string, 1: string}|callable $action
     */
    public function get(string $uri, array|callable $action): void
    {
        $this->addRoute('GET', $uri, $action);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $action
     */
    public function post(string $uri, array|callable $action): void
    {
        $this->addRoute('POST', $uri, $action);
    }

    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string}|callable $action
     */
    public function match(array $methods, string $uri, array|callable $action): void
    {
        foreach ($methods as $method) {
            $this->addRoute(strtoupper($method), $uri, $action);
        }
    }

    /**
     * @param array{0: class-string, 1: string}|callable $action
     */
    private function addRoute(string $method, string $uri, array|callable $action): void
    {
        $normalizedUri = $this->normalizeUri($uri);

        if (str_contains($normalizedUri, '{') && str_contains($normalizedUri, '}')) {
            $this->dynamicRoutes[$method][] = [
                'regex' => $this->compilePattern($normalizedUri),
                'action' => $action,
            ];
            return;
        }

        $this->routes[$method][$normalizedUri] = $action;
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $this->normalizeUri($request->path());

        $action = $this->routes[$method][$path] ?? null;

        if ($action === null && $method === 'HEAD') {
            $action = $this->routes['GET'][$path] ?? null;
        }

        if ($action === null) {
            $matched = $this->matchDynamic($method, $path);
            if ($matched === null && $method === 'HEAD') {
                $matched = $this->matchDynamic('GET', $path);
            }

            if ($matched !== null) {
                $action = $matched['action'];
                $request->setRouteParams($matched['params']);
            }
        }

        if ($action === null) {
            http_response_code(404);
            echo 'Página não encontrada.';
            return;
        }

        if (is_callable($action)) {
            $action($request);
            return;
        }

        [$controllerClass, $controllerMethod] = $action;

        if (!class_exists($controllerClass)) {
            throw new RuntimeException("Controller não encontrado: {$controllerClass}");
        }

        $controller = new $controllerClass($request);

        if (!method_exists($controller, $controllerMethod)) {
            throw new RuntimeException("Método não encontrado: {$controllerClass}::{$controllerMethod}");
        }

        $controller->{$controllerMethod}();
    }

    private function compilePattern(string $pattern): string
    {
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return '#^' . preg_quote($pattern, '#') . '$#u';
        }

        $regex = '#^';
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $matches) === 1) {
                $regex .= '(?P<' . $matches[1] . '>[^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        return $regex . '$#u';
    }

    /**
     * @return array{action: array{0: class-string, 1: string}|callable, params: array<string, string>}|null
     */
    private function matchDynamic(string $method, string $path): ?array
    {
        foreach ($this->dynamicRoutes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = rawurldecode($value);
                    }
                }

                return [
                    'action' => $route['action'],
                    'params' => $params,
                ];
            }
        }

        return null;
    }

    private function normalizeUri(string $uri): string
    {
        $trimmed = '/' . trim($uri, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }
}
