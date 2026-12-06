<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Acesso;

final class AcessoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $acessos = (new Acesso())->listarTodos();

        $this->view->render('sistema/painel/paginas/acessos/listar', [
            'acessos' => $acessos,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $chave = trim($this->request->postString('chave'));
        $grupo = (int) $this->request->postString('grupo', '0');

        if ($nome === '') {
            $this->text('Digite o Nome!');
            return;
        }

        $model = new Acesso();
        if ($model->nomeEmUsoNoGrupo($nome, $grupo, $id)) {
            $this->text('Nome já Cadastrado, escolha outro!!');
            return;
        }

        if ($chave !== '' && $model->chaveEmUsoNoGrupo($chave, $grupo, $id)) {
            $this->text('Chave já Cadastrada, escolha outra!!');
            return;
        }

        $model->salvar($id, $nome, $chave, $grupo);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Acesso())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
