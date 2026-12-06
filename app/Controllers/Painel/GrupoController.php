<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\GrupoAcesso;

final class GrupoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $grupos = (new GrupoAcesso())->listarTodos();

        $this->view->render('sistema/painel/paginas/grupos/listar', [
            'grupos' => $grupos,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));

        if ($nome === '') {
            $this->text('Digite o Nome!');
            return;
        }

        $model = new GrupoAcesso();
        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Nome já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvar($id, $nome);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new GrupoAcesso();
            if ($model->contarAcessos($id) > 0) {
                $this->text('Não é possível excluir o registro, pois existem acessos relacionados a ele primeiro exclua os acessos e depois exclua esse grupo!');
                return;
            }
            $model->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
