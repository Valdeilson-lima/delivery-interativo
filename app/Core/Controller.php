<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;

abstract class Controller
{
    protected Request $request;
    protected View $view;

    public function __construct(Request $request)
    {
        $this->request = $request;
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

        $safeTarget = htmlspecialchars($target, ENT_QUOTES, 'UTF-8');
        echo "<script>window.location='{$safeTarget}'</script>";
    }

    protected function alertRedirect(string $message, string $path): void
    {
        $encodedMessage = json_encode($message, JSON_UNESCAPED_UNICODE);
        $encodedTarget = json_encode($this->request->url($path), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        echo "<script>window.alert({$encodedMessage}); window.location={$encodedTarget};</script>";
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
