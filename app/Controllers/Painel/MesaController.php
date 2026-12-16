<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Mesa;

final class MesaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $mesas = (new Mesa())->listarTodos();

        $this->view->render('sistema/painel/paginas/mesas/listar', [
            'mesas' => $mesas,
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
            $this->text('Digite o Número!');
            return;
        }

        $model = new Mesa();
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
            (new Mesa())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatus(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));
        if ($id > 0) {
            (new Mesa())->alterarStatusAtivo($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }
}
