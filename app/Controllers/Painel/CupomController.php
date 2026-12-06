<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Cupom;

final class CupomController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $cupons = (new Cupom())->listarTodos();
        foreach ($cupons as &$c) {
            $c['valor_formatado'] = $this->formatarMoeda((float) ($c['valor'] ?? 0));
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/cupons/listar', [
            'cupons' => $cupons,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $codigo = trim($this->request->postString('codigo'));
        $valor = (float) str_replace(',', '.', trim($this->request->postString('valor', '0')));

        if ($codigo === '') {
            $this->text('Digite o Código do Cupom!');
            return;
        }

        $model = new Cupom();
        if ($model->codigoEmUso($codigo, $id)) {
            $this->text('Código já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvar($id, $codigo, $valor);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Cupom())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
