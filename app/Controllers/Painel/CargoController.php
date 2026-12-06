<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Cargo;

final class CargoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $cargos = (new Cargo())->listarTodos();

        $this->view->render('sistema/painel/paginas/cargos/listar', [
            'cargos' => $cargos,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));

        $model = new Cargo();

        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Cargo já Cadastrado, escolha outro!!');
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
            (new Cargo())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
