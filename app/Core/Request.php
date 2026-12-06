<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $basePath;
    private string $path;

    /**
     * @var array<string, mixed>
     */
    private array $query;

    /**
     * @var array<string, mixed>
     */
    private array $post;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $files;

    /**
     * @var array<string, string>
     */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $server
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, array<string, mixed>> $files
     */
    public function __construct(array $server, array $query = [], array $post = [], array $files = [])
    {
        $this->method = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));
        $this->query = $query;
        $this->post = $post;
        $this->files = $files;

        $requestUri = (string) ($server['REQUEST_URI'] ?? '/');
        $requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $scriptName = (string) ($server['SCRIPT_NAME'] ?? '/index.php');

        $this->basePath = $this->resolveBasePath($scriptName, $requestPath);
        $this->path = $this->resolveRoutePath($requestPath, $this->basePath);
    }

    public static function capture(): self
    {
        return new self($_SERVER, $_GET, $_POST, $_FILES);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function url(string $path = ''): string
    {
        $trimmed = ltrim($path, '/');

        if ($trimmed === '') {
            return $this->basePath === '' ? '/' : $this->basePath . '/';
        }

        return $this->basePath . '/' . $trimmed;
    }

    public function asset(string $path): string
    {
        return $this->basePath . '/' . ltrim($path, '/');
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /**
     * @param array<string, string> $params
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function routeParam(string $key, string $default = ''): string
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function routeOrQuery(string $key, string $default = ''): string
    {
        if (isset($this->routeParams[$key]) && $this->routeParams[$key] !== '') {
            return $this->routeParams[$key];
        }

        return $this->queryString($key, $default);
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function postString(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;
        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        if (!isset($this->files[$key]) || !is_array($this->files[$key])) {
            return null;
        }

        return $this->files[$key];
    }

    private function resolveBasePath(string $scriptName, string $requestPath): string
    {
        $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($scriptDir === '' || $scriptDir === '.') {
            return '';
        }

        // Quando acessado pela raiz via .htaccess (ex: /delivery-interativo/... -> /delivery-interativo/public/index.php)
        if (str_ends_with($scriptDir, '/public')) {
            $isDirectPublicAccess = $requestPath === $scriptDir || str_starts_with($requestPath, $scriptDir . '/');
            if (!$isDirectPublicAccess) {
                $parentDir = rtrim(str_replace('\\', '/', dirname($scriptDir)), '/');
                return ($parentDir === '' || $parentDir === '.') ? '' : $parentDir;
            }
        }

        return $scriptDir;
    }

    private function resolveRoutePath(string $requestPath, string $basePath): string
    {
        $path = $requestPath;

        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $afterBase = substr($path, strlen($basePath));
            if ($afterBase === '' || str_starts_with($afterBase, '/')) {
                $path = $afterBase;
            }
        }

        $path = '/' . trim($path, '/');

        return $path === '//' ? '/' : $path;
    }
}
