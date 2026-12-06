<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Dia;

final class DiaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $dias = (new Dia())->listarTodos();

        $this->view->render('sistema/painel/paginas/dias/listar', [
            'dias' => $dias,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $dia = trim($this->request->postString('dia'));

        if ($dia === '' || !in_array($dia, Dia::DIAS_SEMANA, true)) {
            $this->text('Selecione um Dia válido!');
            return;
        }

        $model = new Dia();
        if ($model->diaEmUso($dia, $id)) {
            $this->text('Dia já Cadastrado!');
            return;
        }

        $model->salvar($id, $dia);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Dia())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
