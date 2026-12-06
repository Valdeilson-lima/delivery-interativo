<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Fornecedor;

final class FornecedorController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $fornecedores = (new Fornecedor())->listarTodos();

        foreach ($fornecedores as &$f) {
            $f['data_formatada'] = $this->formatarDataBr((string) ($f['data'] ?? ''));
        }
        unset($f);

        $this->view->render('sistema/painel/paginas/fornecedores/listar', [
            'fornecedores' => $fornecedores,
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
        $email = trim($this->request->postString('email'));
        $endereco = trim($this->request->postString('endereco'));
        $tipoChave = trim($this->request->postString('tipo_chave'));
        $chavePix = trim($this->request->postString('chave_pix'));

        $model = new Fornecedor();

        if ($model->telefoneEmUso($telefone, $id)) {
            $this->text('Telefone já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvar($id, [
            'nome' => $nome,
            'telefone' => $telefone,
            'email' => $email,
            'endereco' => $endereco,
            'tipo_chave' => $tipoChave,
            'chave_pix' => $chavePix,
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
            (new Fornecedor())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
