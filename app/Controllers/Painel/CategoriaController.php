<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Slug;
use App\Models\AdicionalCategoria;
use App\Models\Borda;
use App\Models\Categoria;
use App\Models\VariacaoCategoria;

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
        $delivery = trim($this->request->postString('delivery', 'Sim'));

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
            'delivery' => $delivery === 'Não' ? 'Não' : 'Sim',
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

    // ==================== VARIAÇÕES DA CATEGORIA (Módulo 13) ====================

    public function listarVariacoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $variacoes = (new VariacaoCategoria())->listarPorCategoria($categoriaId);

        $this->view->render('sistema/painel/paginas/categorias/listar-variacoes', [
            'variacoes' => $variacoes,
        ]);
    }

    public function inserirVariacoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $sigla = str_replace(' ', '', trim($this->request->postString('sigla')));
        $nome = trim($this->request->postString('nome'));
        $descricao = trim($this->request->postString('descricao'));
        $sabores = (int) $this->request->postString('sabores', '0');

        if ($categoriaId <= 0 || $sigla === '' || $nome === '') {
            $this->text('Preencha a sigla e o nome da variação!');
            return;
        }

        $model = new VariacaoCategoria();
        if ($model->existeSiglaNaCategoria($categoriaId, $sigla)) {
            $this->text('Sigla já Cadastrada, escolha outra!!');
            return;
        }

        $model->criar($categoriaId, $sigla, $nome, $descricao, $sabores);
        $this->text('Salvo com Sucesso');
    }

    public function excluirVariacoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new VariacaoCategoria())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    // ==================== ADICIONAIS DA CATEGORIA (Módulo 13) ====================

    public function listarAdicionais(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $adicionais = (new AdicionalCategoria())->listarPorCategoria($categoriaId);

        foreach ($adicionais as &$a) {
            $a['valor_formatado'] = $this->formatarMoeda((float) ($a['valor'] ?? 0));
        }
        unset($a);

        $this->view->render('sistema/painel/paginas/categorias/listar-adicionais', [
            'adicionais' => $adicionais,
        ]);
    }

    public function inserirAdicionais(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $idAdcEditar = (int) $this->request->postString('id_adc_editar', '0');
        $nome = trim($this->request->postString('nome'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));

        if (($idAdcEditar <= 0 && $categoriaId <= 0) || $nome === '') {
            $this->text('Preencha o nome do adicional!');
            return;
        }

        $model = new AdicionalCategoria();
        if ($categoriaId > 0 && $model->existeNomeNaCategoria($categoriaId, $nome, $idAdcEditar)) {
            $this->text('Adicional já Cadastrado, escolha outro!!');
            return;
        }

        if ($idAdcEditar > 0) {
            $model->atualizar($idAdcEditar, $nome, $valor);
        } else {
            $model->criar($categoriaId, $nome, $valor);
        }
        $this->text('Salvo com Sucesso');
    }

    public function excluirAdicionais(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new AdicionalCategoria())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusAdicionais(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new AdicionalCategoria())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    // ==================== BORDAS DA CATEGORIA (Módulo 13) ====================

    public function listarBordas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $bordas = (new Borda())->listarPorCategoria($categoriaId);

        foreach ($bordas as &$b) {
            $b['valor_formatado'] = $this->formatarMoeda((float) ($b['valor'] ?? 0));
        }
        unset($b);

        $this->view->render('sistema/painel/paginas/categorias/listar-bordas', [
            'bordas' => $bordas,
        ]);
    }

    public function inserirBordas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));

        if ($categoriaId <= 0 || $nome === '') {
            $this->text('Preencha o nome da borda!');
            return;
        }

        $model = new Borda();
        if ($model->existeNomeNaCategoria($categoriaId, $nome)) {
            $this->text('Borda já Cadastrada, escolha outra!!');
            return;
        }

        $model->criar($categoriaId, $nome, $valor);
        $this->text('Salvo com Sucesso');
    }

    public function excluirBordas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Borda())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusBordas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Borda())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }
}
