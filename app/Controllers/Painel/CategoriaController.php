<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Slug;
use App\Models\Categoria;

final class CategoriaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categorias = (new Categoria())->listarAdmin();

        foreach ($categorias as &$c) {
            $descricao = (string) ($c['descricao'] ?? '');
            $c['descricao_resumida'] = mb_strimwidth($descricao, 0, 120, '...');
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/categorias/listar', [
            'categorias' => $categorias,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $descricao = trim($this->request->postString('descricao'));
        $cor = trim($this->request->postString('cor', 'azul'));
        $maisSabores = trim($this->request->postString('mais_sabores', 'Não'));

        $model = new Categoria();

        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Categoria já Cadastrado, escolha outro nome!!');
            return;
        }

        $existente = $id > 0 ? $model->buscarPorId($id) : null;
        $fotoAtual = (string) ($existente['foto'] ?? 'sem-foto.jpg');

        $upload = $this->processarUploadImagem(
            $this->request->file('foto'),
            $this->pastaImagensPainel('categorias'),
            ['png', 'jpg', 'jpeg', 'gif'],
            $fotoAtual,
            'sem-foto.jpg'
        );

        if ($upload['erro'] !== null) {
            $this->text($upload['erro']);
            return;
        }

        $model->salvar($id, [
            'nome' => $nome,
            'descricao' => $descricao,
            'cor' => $cor,
            'foto' => $upload['arquivo'],
            'url' => Slug::gerar($nome),
            'mais_sabores' => $maisSabores,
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
            $model = new Categoria();
            $existente = $model->buscarPorId($id);
            if ($existente !== null) {
                $this->removerArquivoSeExistir(
                    $this->pastaImagensPainel('categorias'),
                    (string) ($existente['foto'] ?? ''),
                    'sem-foto.jpg'
                );
            }
            $model->excluir($id);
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
            (new Categoria())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }
}
