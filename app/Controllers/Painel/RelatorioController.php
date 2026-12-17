<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\AberturaMesa;
use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Produto;
use App\Models\ValorAdiantamento;
use App\Models\Venda;
use DateTimeImmutable;
use DateTimeZone;
use Dompdf\Dompdf;
use Dompdf\Options;

final class RelatorioController extends BasePainelController
{
    public function produtos(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $produtos = (new Produto())->listarOrdenadoPorNome();

        $estoqueBaixo = 0;
        foreach ($produtos as &$p) {
            $p['valor_compra_formatado'] = $this->formatarMoeda((float) ($p['valor_compra'] ?? 0));
            $p['valor_venda_formatado'] = $this->formatarMoeda((float) ($p['valor_venda'] ?? 0));

            if ((int) $p['nivel_estoque'] >= (int) $p['estoque'] && (string) $p['tem_estoque'] === 'Sim') {
                $p['alerta_estoque'] = 'text-danger';
                $estoqueBaixo++;
            } else {
                $p['alerta_estoque'] = '';
            }
        }
        unset($p);

        $this->renderizarRelatorio(
            'sistema/painel/rel/produtos',
            [
                'configSistema' => $config,
                'produtos' => $produtos,
                'estoqueBaixo' => $estoqueBaixo,
                'totalProdutos' => count($produtos),
                'dataHoje' => $this->dataExtensoPtBr(),
                'logoRelSrc' => $this->imagemRaizParaRelatorio((string) ($config['logo_rel'] ?? 'logo_rel.jpg')),
            ],
            $config,
            'produtos.pdf'
        );
    }

    public function contas(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');

        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $pagoFiltro = trim($this->parametroRelatorio('pago', ''));
        $tabela = trim($this->parametroRelatorio('tabela', 'pagar')) === 'receber' ? 'receber' : 'pagar';
        $busca = trim($this->parametroRelatorio('busca', 'data_venc')) === 'data_pgto' ? 'data_pgto' : 'data_venc';

        $contas = $tabela === 'receber'
            ? (new ContaReceber())->listarParaRelatorio($dataInicial, $dataFinal, $pagoFiltro, $busca)
            : (new ContaPagar())->listarParaRelatorio($dataInicial, $dataFinal, $pagoFiltro, $busca);

        $imgVerde = $this->imagemRaizParaRelatorio('verde.jpg');
        $imgVermelho = $this->imagemRaizParaRelatorio('vermelho.jpg');

        $totalPago = 0.0;
        $totalAPagar = 0.0;

        foreach ($contas as &$c) {
            $valor = (float) ($c['valor'] ?? 0);
            $pago = (string) ($c['pago'] ?? 'Não');
            $dataPgto = trim((string) ($c['data_pgto'] ?? ''));

            if ($pago === 'Sim') {
                $totalPago += $valor;
                $c['icone_src'] = $imgVerde;
            } else {
                $totalAPagar += $valor;
                $c['icone_src'] = $imgVermelho;
            }

            $c['valor_formatado'] = $this->formatarMoeda($valor);
            $c['vencimento_formatado'] = $this->formatarDataBr((string) ($c['data_venc'] ?? ''));
            $c['data_pgto_formatada'] = ($dataPgto === '' || $dataPgto === '0000-00-00')
                ? 'Pendente'
                : $this->formatarDataBr($dataPgto);
        }
        unset($c);

        $acaoRel = '';
        if ($pagoFiltro === 'Sim') {
            $acaoRel = ' Pagas ';
        } elseif ($pagoFiltro !== '') {
            $acaoRel = ' Pendentes ';
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/contas',
            [
                'configSistema' => $config,
                'contas' => $contas,
                'dataHoje' => $this->dataExtensoPtBr(),
                'logoRelSrc' => $this->imagemRaizParaRelatorio((string) ($config['logo_rel'] ?? 'logo_rel.jpg')),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
                'textoTabela' => $tabela === 'receber' ? ' à Receber' : ' à Pagar',
                'acaoRel' => $acaoRel,
                'tabelaUpper' => mb_strtoupper($tabela, 'UTF-8'),
                'tabelaPagoLabel' => $tabela === 'receber' ? 'RECEBIDAS' : 'PAGAS',
                'totalPagoFormatado' => $this->formatarMoeda($totalPago),
                'totalAPagarFormatado' => $this->formatarMoeda($totalAPagar),
            ],
            $config,
            'contas.pdf'
        );
    }

    public function lucro(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');

        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);

        $pagarModel = new ContaPagar();
        $receberModel = new ContaReceber();
        $vendaModel = new Venda();

        $totalVendas = $vendaModel->totalVendasNoPeriodo($dataInicial, $dataFinal);
        $totalReceber = $receberModel->totalRecebidoPorTipoNoPeriodo('Conta', $dataInicial, $dataFinal);
        $totalPagar = $pagarModel->totalPagoPorTipoNoPeriodo('Conta', $dataInicial, $dataFinal);
        $totalCompras = $pagarModel->totalPagoPorTipoNoPeriodo('Compra', $dataInicial, $dataFinal);

        $totalEntradas = $totalVendas + $totalReceber;
        $totalSaidas = $totalPagar + $totalCompras;
        $saldoTotal = $totalEntradas - $totalSaidas;

        $classeSaldo = $saldoTotal < 0 ? 'text-danger' : 'text-success';
        $imgSaldo = $saldoTotal < 0 ? 'negativo.jpg' : 'positivo.jpg';

        $this->renderizarRelatorio(
            'sistema/painel/rel/lucro',
            [
                'configSistema' => $config,
                'dataHoje' => $this->dataExtensoPtBr(),
                'logoRelSrc' => $this->imagemRaizParaRelatorio((string) ($config['logo_rel'] ?? 'logo_rel.jpg')),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
                'totalVendasFormatado' => $this->formatarMoeda($totalVendas),
                'totalReceberFormatado' => $this->formatarMoeda($totalReceber),
                'totalPagarFormatado' => $this->formatarMoeda($totalPagar),
                'totalComprasFormatado' => $this->formatarMoeda($totalCompras),
                'totalEntradasFormatado' => $this->formatarMoeda($totalEntradas),
                'totalSaidasFormatado' => $this->formatarMoeda($totalSaidas),
                'saldoTotalFormatado' => $this->formatarMoeda($saldoTotal),
                'classeSaldo' => $classeSaldo,
                'saldoImgSrc' => $this->imagemRaizParaRelatorio($imgSaldo),
            ],
            $config,
            'lucro.pdf'
        );
    }

    public function vendas(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');

        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $statusFiltro = trim($this->parametroRelatorio('status', ''));
        $formaPgto = trim($this->parametroRelatorio('forma_pgto', ''));

        $vendas = (new Venda())->listarParaRelatorio($dataInicial, $dataFinal, $statusFiltro, $formaPgto);

        $imgVerde = $this->imagemRaizParaRelatorio('verde.jpg');
        $imgVermelho = $this->imagemRaizParaRelatorio('vermelho.jpg');

        $totalVendas = 0.0;
        $totalCanceladas = 0.0;

        foreach ($vendas as &$v) {
            $valor = (float) ($v['valor'] ?? 0);
            $statusAtual = (string) ($v['status'] ?? '');

            $v['valor_formatado'] = $this->formatarMoeda($valor);
            $v['total_pago_formatado'] = $this->formatarMoeda((float) ($v['total_pago'] ?? 0));
            $v['troco_formatado'] = $this->formatarMoeda((float) ($v['troco'] ?? 0));
            $v['data_formatada'] = $this->formatarDataBr((string) ($v['data'] ?? ''));

            if ($statusAtual === 'Cancelado') {
                $totalCanceladas += $valor;
                $v['icone_src'] = $imgVermelho;
            } else {
                $totalVendas += $valor;
                $v['icone_src'] = $imgVerde;
            }
        }
        unset($v);

        $acaoRel = '';
        if ($statusFiltro === 'Finalizado') {
            $acaoRel = ' Finalizadas ';
        } elseif ($statusFiltro !== '') {
            $acaoRel = ' Canceladas ';
        }

        $textoForma = $formaPgto !== '' ? ' ' . $formaPgto : '';

        $this->renderizarRelatorio(
            'sistema/painel/rel/vendas',
            [
                'configSistema' => $config,
                'vendas' => $vendas,
                'dataHoje' => $this->dataExtensoPtBr(),
                'logoRelSrc' => $this->imagemRaizParaRelatorio((string) ($config['logo_rel'] ?? 'logo_rel.jpg')),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
                'acaoRel' => $acaoRel,
                'textoForma' => $textoForma,
                'totalVendasFormatado' => $this->formatarMoeda($totalVendas),
                'totalCanceladasFormatado' => $this->formatarMoeda($totalCanceladas),
            ],
            $config,
            'vendas.pdf'
        );
    }

    public function comprovante(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $pedido = (new Venda())->buscarPorIdComCliente($id);
        if ($pedido === null) {
            http_response_code(404);
            $this->text('Pedido não encontrado.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $itens = (new Carrinho())->listarItensPorPedido($id);

        $valor = (float) ($pedido['valor'] ?? 0);
        $totalPago = (float) ($pedido['total_pago'] ?? 0);
        $troco = (float) ($pedido['troco'] ?? 0);
        $taxaEntrega = (float) ($pedido['taxa_entrega'] ?? 0);
        $cupom = (float) ($pedido['cupom'] ?? 0);
        $valorDosItens = max(0.0, $valor - $taxaEntrega + $cupom);

        $tipoPgto = (string) ($pedido['tipo_pgto'] ?? '');
        if ($tipoPgto === 'Cartão de Crédito') {
            $tipoPgto = 'Crédito';
        } elseif ($tipoPgto === 'Cartão de Débito') {
            $tipoPgto = 'Débito';
        }

        $impParam = trim($this->parametroRelatorio('imp', ''));
        $imprimirAutomaticamente = $impParam !== 'Não';

        $this->view->render('sistema/painel/rel/comprovante', [
            'configSistema' => $config,
            'pedido' => $pedido,
            'itens' => $itens,
            'tipoPgtoExibicao' => $tipoPgto,
            'imprimirAutomaticamente' => $imprimirAutomaticamente,
            'fonteComprovante' => (int) ($config['fonte_comprovante'] ?? 11),
            'dataFormatada' => $this->formatarDataBr((string) ($pedido['data'] ?? '')),
            'valorFormatado' => $this->formatarMoeda($valor),
            'totalPagoFormatado' => $this->formatarMoeda($totalPago),
            'trocoFormatado' => $this->formatarMoeda($troco),
            'taxaEntregaFormatada' => $this->formatarMoeda($taxaEntrega),
            'valorDosItensFormatado' => $this->formatarMoeda($valorDosItens),
        ]);
    }

    public function comprovanteMesa(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $abertura = (new AberturaMesa())->buscarPorId($id);
        if ($abertura === null) {
            http_response_code(404);
            $this->text('Abertura de mesa não encontrada.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $itens = (new Carrinho())->listarItensPorMesa($id);
        $totalMesa = 0.0;
        foreach ($itens as $it) {
            $totalMesa += (float) ($it['total_item'] ?? 0);
        }

        $comissaoPerc = (int) ($config['comissao_garcon'] ?? 10);
        $couvertUnit = (float) ($config['couvert'] ?? 0);
        $pessoas = max(1, (int) ($abertura['pessoas'] ?? 1));

        if ((string) ($abertura['status'] ?? '') === 'Fechada') {
            $totalComissao = (float) ($abertura['comissao_garcon'] ?? 0);
            $totalCouvert = (float) ($abertura['couvert'] ?? 0);
            $valorAdiantado = (float) ($abertura['valor_adiantado'] ?? 0);
            $subtotal = (float) ($abertura['subtotal'] ?? max(0.0, $totalMesa + $totalComissao + $totalCouvert - $valorAdiantado));
        } else {
            $totalComissao = ($comissaoPerc > 0 && $totalMesa > 0) ? round(($totalMesa * $comissaoPerc) / 100, 2) : 0.0;
            $totalCouvert = round($pessoas * $couvertUnit, 2);
            $valorAdiantado = (new ValorAdiantamento())->somarPorAbertura($id);
            $subtotal = round(max(0.0, $totalMesa + $totalComissao + $totalCouvert - $valorAdiantado), 2);
        }

        $impParam = trim($this->parametroRelatorio('imp', ''));
        $imprimirAutomaticamente = $impParam !== 'Não' && ((string) ($config['impressao_automatica'] ?? 'Não')) === 'Sim';

        $this->view->render('sistema/painel/rel/comprovante-mesa', [
            'configSistema' => $config,
            'abertura' => $abertura,
            'itens' => $itens,
            'imprimirAutomaticamente' => $imprimirAutomaticamente,
            'fonteComprovante' => (int) ($config['fonte_comprovante'] ?? 11),
            'dataFormatada' => $this->formatarDataBr((string) ($abertura['data'] ?? '')),
            'horarioAbertura' => substr((string) ($abertura['horario_abertura'] ?? ''), 0, 5),
            'totalMesaFormatado' => $this->formatarMoeda($totalMesa),
            'totalComissao' => $totalComissao,
            'totalComissaoFormatado' => $this->formatarMoeda($totalComissao),
            'totalCouvert' => $totalCouvert,
            'totalCouvertFormatado' => $this->formatarMoeda($totalCouvert),
            'valorAdiantado' => $valorAdiantado,
            'valorAdiantadoFormatado' => $this->formatarMoeda($valorAdiantado),
            'subtotalFormatado' => $this->formatarMoeda($subtotal),
        ]);
    }

    public function comprovanteCliente(): void
    {
        $id = (int) $this->parametroRelatorio('id', '0');
        $pedido = (new Venda())->buscarPorIdComCliente($id);
        if ($pedido === null) {
            http_response_code(404);
            $this->text('Pedido não encontrado.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $itens = (new Carrinho())->listarItensPorPedido($id);

        $valor = (float) ($pedido['valor'] ?? 0);
        $totalPago = (float) ($pedido['total_pago'] ?? 0);
        $troco = (float) ($pedido['troco'] ?? 0);
        $taxaEntrega = (float) ($pedido['taxa_entrega'] ?? 0);
        $cupom = (float) ($pedido['cupom'] ?? 0);
        $valorDosItens = max(0.0, $valor - $taxaEntrega + $cupom);

        $tipoPgto = (string) ($pedido['tipo_pgto'] ?? '');
        if ($tipoPgto === 'Cartão de Crédito') {
            $tipoPgto = 'Crédito';
        } elseif ($tipoPgto === 'Cartão de Débito') {
            $tipoPgto = 'Débito';
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/comprovante',
            [
                'configSistema' => $config,
                'pedido' => $pedido,
                'itens' => $itens,
                'tipoPgtoExibicao' => $tipoPgto,
                'imprimirAutomaticamente' => false,
                'fonteComprovante' => (int) ($config['fonte_comprovante'] ?? 11),
                'dataFormatada' => $this->formatarDataBr((string) ($pedido['data'] ?? '')),
                'valorFormatado' => $this->formatarMoeda($valor),
                'totalPagoFormatado' => $this->formatarMoeda($totalPago),
                'trocoFormatado' => $this->formatarMoeda($troco),
                'taxaEntregaFormatada' => $this->formatarMoeda($taxaEntrega),
                'valorDosItensFormatado' => $this->formatarMoeda($valorDosItens),
            ],
            $config,
            'comprovante_' . $id . '.pdf',
            [0, 0, 420.28, 600.89]
        );
    }

    public function reciboConta(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $conta = (new ContaPagar())->buscarParaRecibo($id);
        if ($conta === null) {
            http_response_code(404);
            $this->text('Conta não encontrada.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $dataPgtoRaw = trim((string) ($conta['data_pgto'] ?? ''));
        $dataPgtoF = ($dataPgtoRaw !== '' && $dataPgtoRaw !== '0000-00-00')
            ? $this->formatarDataBr($dataPgtoRaw)
            : date('d/m/Y');

        $this->renderizarRelatorio(
            'sistema/painel/rel/recibo-conta',
            [
                'configSistema' => $config,
                'conta' => $conta,
                'valorFormatado' => $this->formatarMoeda((float) ($conta['valor'] ?? 0)),
                'dataPgtoFormatada' => $dataPgtoF,
                'numeroRecibo' => date('Y/m'),
                'logoRelSrc' => $this->imagemRaizParaRelatorio((string) ($config['logo_rel'] ?? 'logo_rel.jpg')),
            ],
            $config,
            'reciboConta.pdf',
            [0, 0, 595.28, 320.89]
        );
    }

    /**
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $config
     * @param string|list<float|int> $paper
     */
    private function renderizarRelatorio(
        string $template,
        array $dados,
        array $config,
        string $nomePdf,
        string|array $paper = 'A4'
    ): void {
        $html = $this->view->capture($template, $dados);

        if (strtoupper((string) ($config['tipo_rel'] ?? 'PDF')) !== 'PDF') {
            echo $html;
            return;
        }

        $dompdfAutoload = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'dompdf' . DIRECTORY_SEPARATOR . 'autoload.inc.php';
        if (!is_file($dompdfAutoload)) {
            echo $html;
            return;
        }

        $prevReporting = error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        ob_start();
        try {
            require_once $dompdfAutoload;

            $options = new Options();
            $options->set('isRemoteEnabled', false);

            $pdf = new Dompdf($options);
            if (is_array($paper)) {
                $pdf->setPaper($paper);
            } else {
                $pdf->setPaper($paper, 'portrait');
            }
            $pdf->loadHtml($html);
            $pdf->render();
            $pdfBytes = $pdf->output();
        } finally {
            ob_end_clean();
            error_reporting($prevReporting);
        }

        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $nomePdf . '"');
            header('Content-Length: ' . strlen($pdfBytes));
        }

        echo $pdfBytes;
    }

    private function parametroRelatorio(string $chave, string $padrao = ''): string
    {
        $valorPost = $this->request->post($chave);
        if ($valorPost !== null) {
            return (string) $valorPost;
        }

        $valorQuery = $this->request->query($chave);
        if ($valorQuery !== null) {
            return (string) $valorQuery;
        }

        return $padrao;
    }

    private function textoApuracao(string $dataInicial, string $dataFinal): string
    {
        $dataInicialF = $this->formatarDataBr($dataInicial);
        $dataFinalF = $this->formatarDataBr($dataFinal);

        if ($dataInicial === $dataFinal) {
            return 'APURADO EM ' . $dataInicialF;
        }

        if ($dataInicial === '1980-01-01') {
            return 'APURADO EM TODO O PERÍODO';
        }

        return 'APURAÇÃO DE ' . $dataInicialF . ' ATÉ ' . $dataFinalF;
    }

    private function imagemRaizParaRelatorio(string $arquivo): string
    {
        $nome = basename(trim($arquivo));
        $caminho = $this->pastaImagensRaiz() . DIRECTORY_SEPARATOR . $nome;
        if ($nome !== '' && is_file($caminho)) {
            $ext = strtolower((string) pathinfo($caminho, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'gif' => 'image/gif',
                default => 'image/jpeg',
            };
            $dados = file_get_contents($caminho);
            if ($dados !== false) {
                return 'data:' . $mime . ';base64,' . base64_encode($dados);
            }
        }

        return $this->request->asset('img/' . $nome);
    }

    private function dataExtensoPtBr(): string
    {
        $dias = [
            0 => 'domingo',
            1 => 'segunda-feira',
            2 => 'terça-feira',
            3 => 'quarta-feira',
            4 => 'quinta-feira',
            5 => 'sexta-feira',
            6 => 'sábado',
        ];
        $meses = [
            1 => 'janeiro',
            2 => 'fevereiro',
            3 => 'março',
            4 => 'abril',
            5 => 'maio',
            6 => 'junho',
            7 => 'julho',
            8 => 'agosto',
            9 => 'setembro',
            10 => 'outubro',
            11 => 'novembro',
            12 => 'dezembro',
        ];

        $agora = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
        $diaSemana = $dias[(int) $agora->format('w')] ?? '';
        $dia = $agora->format('d');
        $mes = $meses[(int) $agora->format('n')] ?? '';
        $ano = $agora->format('Y');

        return mb_strtoupper("{$diaSemana}, {$dia} de {$mes} de {$ano}", 'UTF-8');
    }
}
