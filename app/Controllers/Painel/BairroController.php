<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Bairro;

final class BairroController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $bairros = (new Bairro())->listarTodos();

        foreach ($bairros as &$b) {
            $b['valor_formatado'] = $this->formatarMoeda((float) ($b['valor'] ?? 0));
        }
        unset($b);

        $this->view->render('sistema/painel/paginas/bairros/listar', [
            'bairros' => $bairros,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));

        $model = new Bairro();

        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Localidade já Cadastrada, escolha outra!!');
            return;
        }

        $model->salvar($id, $nome, $valor);

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Bairro())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
