<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Venda;

final class VendaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->request->postString('dataInicial'), $hoje);
        $dataFinal = $this->normalizarDataIso($this->request->postString('dataFinal'), $hoje);
        $status = trim($this->request->postString('status'));

        $vendas = (new Venda())->listarVendasPeriodo($dataInicial, $dataFinal, $status);

        $totalVendas = 0.0;

        foreach ($vendas as &$v) {
            $valor = (float) ($v['valor'] ?? 0);
            $statusAtual = (string) ($v['status'] ?? '');

            $v['valor_formatado'] = $this->formatarMoeda($valor);
            $v['total_pago_formatado'] = $this->formatarMoeda((float) ($v['total_pago'] ?? 0));
            $v['troco_formatado'] = $this->formatarMoeda((float) ($v['troco'] ?? 0));
            $v['taxa_entrega_formatada'] = $this->formatarMoeda((float) ($v['taxa_entrega'] ?? 0));
            $v['data_formatada'] = $this->formatarDataBr((string) ($v['data'] ?? ''));

            if ($statusAtual === 'Finalizado') {
                $v['classe_alerta'] = 'text-verde';
                $v['classe_linha'] = '';
                $totalVendas += $valor;
            } elseif ($statusAtual === 'Cancelado') {
                $v['classe_alerta'] = 'text-danger';
                $v['classe_linha'] = 'text-muted';
            } else {
                $v['classe_alerta'] = 'text-primary';
                $v['classe_linha'] = '';
                $totalVendas += $valor;
            }
        }
        unset($v);

        $this->view->render('sistema/painel/paginas/vendas/listar', [
            'vendas' => $vendas,
            'totalVendasFormatado' => $this->formatarMoeda($totalVendas),
        ]);
    }

    public function baixar(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Venda())->baixar($id, (int) $usuario['id']);
        }

        $this->text('Baixado com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Venda())->cancelar($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
