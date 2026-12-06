<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Renderiza uma view dentro de app/Views/.
     *
     * @param array<string, mixed> $dados
     */
    public function render(string $template, array $dados = []): void
    {
        $viewPath = $this->resolvePath($template);

        $url = fn(string $path = ''): string => $this->request->url($path);
        $asset = fn(string $path): string => $this->request->asset($path);
        $e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $js = static function (mixed $value): string {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            return htmlspecialchars($encoded !== false ? $encoded : '""', ENT_QUOTES, 'UTF-8');
        };
        $json = static function (mixed $value): string {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
            return $encoded !== false ? $encoded : '""';
        };
        $partial = function (string $partialTemplate, array $extraDados = []) use ($dados): void {
            $this->render($partialTemplate, array_merge($dados, $extraDados));
        };

        extract($dados, EXTR_SKIP);

        require $viewPath;
    }

    /**
     * Renderiza uma view e retorna o HTML gerado como string (útil para relatórios/PDF).
     *
     * @param array<string, mixed> $dados
     */
    public function capture(string $template, array $dados = []): string
    {
        ob_start();
        $this->render($template, $dados);
        return (string) ob_get_clean();
    }

    private function resolvePath(string $template): string
    {
        $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($template, '/\\'));
        if (!str_ends_with($relativePath, '.php')) {
            $relativePath .= '.php';
        }

        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . $relativePath;

        if (!is_file($fullPath)) {
            throw new RuntimeException("View não encontrada: {$template}");
        }

        return $fullPath;
    }
}
