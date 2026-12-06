<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Usuario;

abstract class BasePainelController extends Controller
{
    /**
     * Garante que há um usuário autenticado na sessão.
     *
     * @return array<string, mixed>|null
     */
    protected function exigirAutenticacao(bool $ajax = true): ?array
    {
        if (!Session::has('id')) {
            if ($ajax) {
                $this->text('Sessão expirada. Faça login novamente!', 401);
            } else {
                $this->redirect('sistema');
            }
            return null;
        }

        $id = (int) Session::get('id');
        if ($id <= 0) {
            if ($ajax) {
                $this->text('Sessão expirada. Faça login novamente!', 401);
            } else {
                $this->redirect('sistema');
            }
            return null;
        }

        $usuario = (new Usuario())->buscarPorId($id);
        if ($usuario === null) {
            Session::destroy();
            if ($ajax) {
                $this->text('Sessão expirada. Faça login novamente!', 401);
            } else {
                $this->redirect('sistema');
            }
            return null;
        }

        return $usuario;
    }

    /**
     * Converte string numérica (aceitando vírgula ou ponto) em float seguro para PostgreSQL.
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

    protected function formatarDataBr(?string $data): string
    {
        $valor = trim((string) $data);
        if ($valor === '' || !str_contains($valor, '-')) {
            return $valor;
        }

        return implode('/', array_reverse(explode('-', substr($valor, 0, 10))));
    }

    protected function formatarMoeda(float|string $valor): string
    {
        return number_format((float) $valor, 2, ',', '.');
    }

    /**
     * @param array<string, mixed>|null $arquivo
     * @param list<string> $extensoesPermitidas
     * @return array{arquivo: string, erro: ?string}
     */
    protected function processarUploadImagem(
        ?array $arquivo,
        string $diretorioDestino,
        array $extensoesPermitidas,
        string $arquivoAtual,
        string $arquivoPadrao
    ): array {
        if ($arquivo === null || empty($arquivo['name'])) {
            return ['arquivo' => $arquivoAtual, 'erro' => null];
        }

        $nomeOriginal = basename((string) $arquivo['name']);
        $extensao = strtolower((string) pathinfo($nomeOriginal, PATHINFO_EXTENSION));

        if (!in_array($extensao, $extensoesPermitidas, true)) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'Extensão de Imagem não permitida!'];
        }

        $nomeGerado = date('d-m-Y H:i:s') . '-' . $nomeOriginal;
        $nomeGerado = preg_replace('/[ :]+/', '-', $nomeGerado) ?? $nomeOriginal;

        if (!is_dir($diretorioDestino)) {
            mkdir($diretorioDestino, 0775, true);
        }

        $tmpName = (string) ($arquivo['tmp_name'] ?? '');
        $destino = $diretorioDestino . DIRECTORY_SEPARATOR . $nomeGerado;

        if ($tmpName !== '' && move_uploaded_file($tmpName, $destino)) {
            if ($arquivoAtual !== '' && $arquivoAtual !== $arquivoPadrao) {
                $anterior = $diretorioDestino . DIRECTORY_SEPARATOR . basename($arquivoAtual);
                if (is_file($anterior)) {
                    @unlink($anterior);
                }
            }

            return ['arquivo' => $nomeGerado, 'erro' => null];
        }

        return ['arquivo' => $arquivoAtual, 'erro' => 'Erro ao enviar a imagem!'];
    }

    protected function pastaImagensPainel(string $subpasta): string
    {
        return dirname(__DIR__, 3)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'painel'
            . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . $subpasta;
    }

    protected function pastaImagensRaiz(): string
    {
        return dirname(__DIR__, 3)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'img';
    }

    protected function removerArquivoSeExistir(string $diretorio, string $arquivo, string $arquivoPadrao): void
    {
        $nome = basename(trim($arquivo));
        if ($nome === '' || $nome === $arquivoPadrao) {
            return;
        }

        $caminho = $diretorio . DIRECTORY_SEPARATOR . $nome;
        if (is_file($caminho)) {
            @unlink($caminho);
        }
    }

    protected function formatarWhatsapp(string $telefone): string
    {
        $digitos = preg_replace('/\D+/', '', $telefone) ?? '';
        return $digitos !== '' ? '55' . $digitos : '';
    }

    protected function thumbnailArquivoConta(string $arquivo): string
    {
        $nome = trim($arquivo);
        if ($nome === '') {
            return 'sem-foto.jpg';
        }

        $ext = strtolower((string) pathinfo($nome, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return 'pdf.png';
        }
        if ($ext === 'rar' || $ext === 'zip') {
            return 'rar.png';
        }

        return $nome;
    }

    protected function normalizarDataIso(string $valor, string $padrao): string
    {
        $limpo = trim($valor);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpo) === 1) {
            return $limpo;
        }

        return $padrao;
    }
}
