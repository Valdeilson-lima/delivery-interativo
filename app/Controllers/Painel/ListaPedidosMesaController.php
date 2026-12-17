<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\AberturaMesa;

final class ListaPedidosMesaController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $dataInicial = trim($this->request->postString('dataInicial', $hoje));
        $dataFinal = trim($this->request->postString('dataFinal', $hoje));

        if ($dataInicial === '') {
            $dataInicial = $hoje;
        }
        if ($dataFinal === '') {
            $dataFinal = $hoje;
        }

        $registros = (new AberturaMesa())->listarFechadasPorPeriodo($dataInicial, $dataFinal);

        $totalVendas = 0.0;
        foreach ($registros as &$r) {
            $total = (float) ($r['total'] ?? 0);
            $comissao = (float) ($r['comissao_garcon'] ?? 0);
            $couvert = (float) ($r['couvert'] ?? 0);
            $valorAdiantado = (float) ($r['valor_adiantado'] ?? 0);
            $subtotal = (float) ($r['subtotal'] ?? 0);

            $totalVendas += $subtotal;

            $r['total_formatado'] = $this->formatarMoeda($total);
            $r['comissao_formatada'] = $this->formatarMoeda($comissao);
            $r['couvert_formatado'] = $this->formatarMoeda($couvert);
            $r['valor_adiantado_formatado'] = $this->formatarMoeda($valorAdiantado);
            $r['subtotal_formatado'] = $this->formatarMoeda($subtotal);
            $r['data_formatada'] = $this->formatarDataBr((string) ($r['data'] ?? ''));
            $r['horario_abertura_curto'] = substr((string) ($r['horario_abertura'] ?? ''), 0, 5);
            $r['horario_fechamento_curto'] = substr((string) ($r['horario_fechamento'] ?? ''), 0, 5);
        }
        unset($r);

        $this->view->render('sistema/painel/paginas/lista_pedidos_mesas/listar', [
            'registros' => $registros,
            'totalVendasFormatado' => $this->formatarMoeda($totalVendas),
        ]);
    }
}
