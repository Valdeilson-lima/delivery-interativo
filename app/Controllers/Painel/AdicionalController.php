<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Adicional;

final class AdicionalController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $adicionais = (new Adicional())->listarGlobais();
        foreach ($adicionais as &$a) {
            $a['valor_formatado'] = $this->formatarMoeda((float) ($a['valor'] ?? 0));
        }
        unset($a);

        $this->view->render('sistema/painel/paginas/adicionais/listar', [
            'adicionais' => $adicionais,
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

        if ($nome === '') {
            $this->text('Digite o Nome do Adicional!');
            return;
        }

        $model = new Adicional();
        if ($model->nomeGlobalEmUso($nome, $id)) {
            $this->text('Adicional já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvarGlobal($id, $nome, $valor);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Adicional())->excluirGlobal($id);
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
            (new Adicional())->alterarStatusGlobal($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }
}
