<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\FormaPgto;

final class FormaPgtoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $formas = (new FormaPgto())->listarTodos();

        $this->view->render('sistema/painel/paginas/formas_pgto/listar', [
            'formas' => $formas,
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
            $this->text('Digite o Nome da Forma de Pagamento!');
            return;
        }

        $model = new FormaPgto();
        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Pgto já Cadastrado, escolha outro!!');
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
            (new FormaPgto())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
