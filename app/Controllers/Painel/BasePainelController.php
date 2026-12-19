<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Usuario;
use App\Models\UsuarioPermissao;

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
     * Garante autenticação e autorização em ao menos uma das chaves de permissão informadas.
     *
     * @param string|list<string> $chaves
     * @return array<string, mixed>|null
     */
    protected function exigirPermissao(string|array $chaves, bool $ajax = true): ?array
    {
        $usuario = $this->exigirAutenticacao($ajax);
        if ($usuario === null) {
            return null;
        }

        if (((string) ($usuario['nivel'] ?? '')) === 'Administrador') {
            return $usuario;
        }

        $requeridas = is_array($chaves) ? $chaves : [$chaves];
        $chavesUsuario = (new UsuarioPermissao())->listarChavesPorUsuario((int) ($usuario['id'] ?? 0));

        foreach ($requeridas as $chave) {
            if (in_array($chave, $chavesUsuario, true)) {
                return $usuario;
            }
        }

        if ($ajax) {
            $this->text('Acesso negado! Você não possui permissão para esta ação.', 403);
        } else {
            $this->redirect('sistema/painel');
        }

        return null;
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
        string $arquivoPadrao,
        bool $removerAnterior = true
    ): array {
        if ($arquivo === null) {
            return ['arquivo' => $arquivoAtual, 'erro' => null];
        }

        $codigoErro = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($codigoErro === UPLOAD_ERR_NO_FILE || empty($arquivo['name'])) {
            return ['arquivo' => $arquivoAtual, 'erro' => null];
        }

        if ($codigoErro !== UPLOAD_ERR_OK) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'Erro ao enviar o arquivo (código ' . $codigoErro . ')!'];
        }

        $tamanhoMaximoBytes = 5 * 1024 * 1024;
        $tamanho = (int) ($arquivo['size'] ?? 0);
        if ($tamanho <= 0 || $tamanho > $tamanhoMaximoBytes) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'Tamanho de arquivo inválido (máximo permitido: 5 MB)!'];
        }

        $nomeOriginal = basename((string) $arquivo['name']);
        $extensao = strtolower((string) pathinfo($nomeOriginal, PATHINFO_EXTENSION));

        if (!in_array($extensao, $extensoesPermitidas, true)) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'Extensão de Imagem não permitida!'];
        }

        $tmpName = (string) ($arquivo['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'Erro ao enviar a imagem!'];
        }

        $mimePorExtensao = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'rar' => ['application/x-rar', 'application/x-rar-compressed', 'application/vnd.rar'],
        ];

        $extensoesImagem = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($extensao, $extensoesImagem, true) && @getimagesize($tmpName) === false) {
            return ['arquivo' => $arquivoAtual, 'erro' => 'O arquivo enviado não é uma imagem válida!'];
        }

        if (function_exists('finfo_open') && isset($mimePorExtensao[$extensao])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeDetectado = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';
            if ($finfo !== false) {
                finfo_close($finfo);
            }
            if ($mimeDetectado !== '' && !in_array($mimeDetectado, $mimePorExtensao[$extensao], true)) {
                return ['arquivo' => $arquivoAtual, 'erro' => 'Tipo de arquivo não corresponde à extensão informada!'];
            }
        }

        $nomeGerado = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $extensao;

        if (!is_dir($diretorioDestino)) {
            mkdir($diretorioDestino, 0775, true);
        }

        $destino = $diretorioDestino . DIRECTORY_SEPARATOR . $nomeGerado;

        if (move_uploaded_file($tmpName, $destino)) {
            if ($removerAnterior && $arquivoAtual !== '' && $arquivoAtual !== $arquivoPadrao) {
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
