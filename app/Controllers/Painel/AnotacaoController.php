<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Anotacao;

final class AnotacaoController extends BasePainelController
{
    public function listar(): void
    {
        $usuario = $this->exigirPermissao('anotacoes');
        if ($usuario === null) {
            return;
        }

        $anotacoes = (new Anotacao())->listarVisiveis((int) ($usuario['id'] ?? 0));
        foreach ($anotacoes as &$a) {
            $a['data_br'] = $this->formatarDataBr((string) ($a['data'] ?? ''));
        }
        unset($a);

        $this->view->render('sistema/painel/paginas/anotacoes/listar', [
            'anotacoes' => $anotacoes,
        ]);
    }

    public function salvar(): void
    {
        $usuario = $this->exigirPermissao('anotacoes');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $titulo = trim($this->request->postString('titulo', ''));
        $msg = trim($this->request->postString('msg', ''));
        $mostrarHome = trim($this->request->postString('mostrar_home', 'Não'));
        $privado = trim($this->request->postString('privado', 'Não'));

        if ($titulo === '') {
            $this->text('Digite um título para a anotação!');
            return;
        }

        $usuarioId = (int) ($usuario['id'] ?? 0);
        $ehAdmin = ((string) ($usuario['nivel'] ?? '')) === 'Administrador';
        $model = new Anotacao();

        if ($id > 0) {
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Anotação não encontrada!', 404);
                return;
            }
            $autorId = (int) ($existente['usuario'] ?? 0);
            if ($autorId !== $usuarioId && (!$ehAdmin || (string) ($existente['privado'] ?? 'Não') === 'Sim')) {
                $this->text('Você não tem permissão para editar esta anotação!', 403);
                return;
            }
        }

        $model->salvar($id, $titulo, $msg, $usuarioId, $mostrarHome, $privado);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        $usuario = $this->exigirPermissao('anotacoes');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new Anotacao();
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Anotação não encontrada!', 404);
                return;
            }
            $usuarioId = (int) ($usuario['id'] ?? 0);
            $ehAdmin = ((string) ($usuario['nivel'] ?? '')) === 'Administrador';
            $autorId = (int) ($existente['usuario'] ?? 0);
            if ($autorId !== $usuarioId && (!$ehAdmin || (string) ($existente['privado'] ?? 'Não') === 'Sim')) {
                $this->text('Você não tem permissão para excluir esta anotação!', 403);
                return;
            }
            $model->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
