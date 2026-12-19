<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Frequencia;

final class FrequenciaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirPermissao('frequencias') === null) {
            return;
        }

        $frequencias = (new Frequencia())->listarTodos();

        $this->view->render('sistema/painel/paginas/frequencias/listar', [
            'frequencias' => $frequencias,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirPermissao('frequencias') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $frequencia = trim($this->request->postString('frequencia'));
        $dias = max(0, (int) $this->request->postString('dias', '0'));

        if ($frequencia === '') {
            $this->text('Digite o nome da Frequência!');
            return;
        }

        $model = new Frequencia();
        if ($model->nomeEmUso($frequencia, $id)) {
            $this->text('Frequência já cadastrada!');
            return;
        }

        $model->salvar($id, $frequencia, $dias);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirPermissao('frequencias') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Frequencia())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
