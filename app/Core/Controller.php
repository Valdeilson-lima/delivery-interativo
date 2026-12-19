<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;

abstract class Controller
{
    protected readonly View $view;

    public function __construct(protected readonly Request $request)
    {
        $this->view = new View($request);
    }

    /**
     * Renderiza uma view injetando configurações globais do PostgreSQL e resumo do carrinho.
     *
     * @param array<string, mixed> $dados
     */
    protected function render(string $template, array $dados = []): void
    {
        $carrinhoModel = new Carrinho();
        $configModel = new ConfiguracaoSistema();
        $configSistema = $configModel->obter();

        $ativoSistema = (string) ($configSistema['ativo'] ?? 'Sim');
        if ($ativoSistema !== 'Sim' && $ativoSistema !== '') {
            $imgUrl = htmlspecialchars($this->request->asset('img/bloqueio.png'), ENT_QUOTES, 'UTF-8');
            echo '<style type="text/css">@media only screen and (max-width: 700px) { .imgsistema_mobile { width: 300px; } }</style>';
            echo '<div style="text-align: center; margin-top: 100px"><img src="' . $imgUrl . '" class="imgsistema_mobile"></div>';
            return;
        }

        $dadosGlobais = [
            'app' => Config::all(),
            'configSistema' => $configSistema,
            'carrinhoResumo' => $carrinhoModel->resumoPopup(),
        ];

        $this->view->render($template, array_merge($dadosGlobais, $dados));
    }

    protected function redirect(string $path): void
    {
        $target = $this->request->url($path);

        if (!headers_sent()) {
            header('Location: ' . $target);
            return;
        }

        $safeTarget = json_encode(
            $target,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        echo "<script>window.location={$safeTarget};</script>";
    }

    protected function alertRedirect(string $message, string $path): void
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $encodedMessage = json_encode($message, $flags);
        $encodedTarget = json_encode($this->request->url($path), $flags);

        echo "<script>window.alert({$encodedMessage}); window.location={$encodedTarget};</script>";
    }

    /**
     * Converte string numérica (pt-BR ou ISO) em float seguro.
     */
    protected function parseDecimal(string $valor): float
    {
        $limpo = trim($valor);
        if ($limpo === '') {
            return 0.0;
        }

        $limpo = str_replace(['R$', ' '], '', $limpo);
        if (str_contains($limpo, ',')) {
            $limpo = str_replace('.', '', $limpo);
            $limpo = str_replace(',', '.', $limpo);
        }

        return is_numeric($limpo) ? (float) $limpo : 0.0;
    }

    protected function text(string $content, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/plain; charset=utf-8');
        }

        echo $content;
    }

    protected function html(string $content, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo $content;
    }
}
