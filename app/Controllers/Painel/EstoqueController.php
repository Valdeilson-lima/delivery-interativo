<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\EstoqueMovimentacao;
use App\Models\Produto;

final class EstoqueController extends BasePainelController
{
    public function listarEstoque(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $produtos = (new Produto())->listarEstoqueBaixo();

        foreach ($produtos as &$p) {
            $p['valor_compra_formatado'] = $this->formatarMoeda((float) ($p['valor_compra'] ?? 0));
            $p['valor_venda_formatado'] = $this->formatarMoeda((float) ($p['valor_venda'] ?? 0));
        }
        unset($p);

        $this->view->render('sistema/painel/paginas/estoque/listar', [
            'produtos' => $produtos,
        ]);
    }

    public function listarEntradas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $movimentacoes = (new EstoqueMovimentacao())->listarEntradas();

        foreach ($movimentacoes as &$m) {
            $m['data_formatada'] = $this->formatarDataBr((string) ($m['data'] ?? ''));
        }
        unset($m);

        $this->view->render('sistema/painel/paginas/movimentacoes/listar', [
            'movimentacoes' => $movimentacoes,
        ]);
    }

    public function listarSaidas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $movimentacoes = (new EstoqueMovimentacao())->listarSaidas();

        foreach ($movimentacoes as &$m) {
            $m['data_formatada'] = $this->formatarDataBr((string) ($m['data'] ?? ''));
        }
        unset($m);

        $this->view->render('sistema/painel/paginas/movimentacoes/listar', [
            'movimentacoes' => $movimentacoes,
        ]);
    }
}
