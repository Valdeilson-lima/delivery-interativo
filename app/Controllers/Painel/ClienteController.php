<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Cliente;

final class ClienteController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $clientes = (new Cliente())->listarTodos();

        foreach ($clientes as &$c) {
            $c['data_formatada'] = $this->formatarDataBr((string) ($c['data'] ?? ''));
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/clientes/listar', [
            'clientes' => $clientes,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $telefone = trim($this->request->postString('telefone'));
        $rua = trim($this->request->postString('rua'));
        $numero = trim($this->request->postString('numero'));
        $bairro = trim($this->request->postString('bairro'));
        $complemento = trim($this->request->postString('complemento'));

        $model = new Cliente();

        if ($model->telefoneEmUso($telefone, $id)) {
            $this->text('Telefone já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvar($id, [
            'nome' => $nome,
            'telefone' => $telefone,
            'rua' => $rua,
            'numero' => $numero,
            'bairro' => $bairro,
            'complemento' => $complemento,
        ]);

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Cliente())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
