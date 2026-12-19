<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\AberturaMesa;
use App\Models\Anotacao;
use App\Models\Caixa;
use App\Models\Carrinho;
use App\Models\Cliente;
use App\Models\ConfiguracaoSistema;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Produto;
use App\Models\Usuario;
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
            'totalPorPessoaFormatado' => $this->formatarMoeda($pessoas > 0 ? round($subtotal / $pessoas, 2) : $subtotal),
        ]);
    }

    public function comprovanteItemMesa(): void
    {
        if ($this->exigirAutenticacao(false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $item = (new Carrinho())->buscarItemMesaPorId($id);
        if ($item === null) {
            http_response_code(404);
            $this->text('Item não encontrado.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $impParam = trim($this->parametroRelatorio('imp', ''));
        $imprimirAuto = $impParam !== 'Não' && ((string) ($config['impressao_automatica'] ?? 'Não')) === 'Sim';

        $this->view->render('sistema/painel/rel/comprovante-item-mesa', [
            'configSistema' => $config,
            'item' => $item,
            'fonteComprovante' => (int) ($config['fonte_comprovante'] ?? 11),
            'imprimirAutomaticamente' => $imprimirAuto,
        ]);
    }

    public function caixas(): void
    {
        $usuario = $this->exigirPermissao('caixas', false);
        if ($usuario === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $operador = (int) $this->parametroRelatorio('operador', '0');

        if (!in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true)) {
            $operador = (int) ($usuario['id'] ?? 0);
        }

        $caixas = (new Caixa())->listarPorPeriodo($dataInicial, $dataFinal, $operador);
        $totalQuebras = 0;
        foreach ($caixas as &$c) {
            $c['data_abertura_br'] = $this->formatarDataBr((string) ($c['data_abertura'] ?? ''));
            if (!empty($c['data_fechamento']) && abs((float) ($c['quebra'] ?? 0)) >= 0.005) {
                $totalQuebras++;
            }
        }
        unset($c);

        $this->renderizarRelatorio(
            'sistema/painel/rel/caixa',
            [
                'configSistema' => $config,
                'caixas' => $caixas,
                'totalQuebras' => $totalQuebras,
                'dataHoje' => $this->dataExtensoPtBr(),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
            ],
            $config,
            'caixas.pdf'
        );
    }

    public function detalhamentoCaixa(): void
    {
        $usuario = $this->exigirPermissao('caixas', false);
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $detalhamento = (new Caixa())->obterDetalhamento($id);
        if ($detalhamento === null) {
            http_response_code(404);
            $this->text('Caixa não encontrado.');
            return;
        }

        $caixa = $detalhamento['caixa'];
        $ehAdminOuGerente = in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true);
        if (!$ehAdminOuGerente && (int) ($caixa['operador'] ?? 0) !== (int) ($usuario['id'] ?? 0)) {
            http_response_code(403);
            $this->text('Acesso negado ao detalhamento deste caixa.');
            return;
        }

        foreach ($detalhamento['entradas'] as &$ent) {
            $ent['data_pgto_br'] = $this->formatarDataBr((string) ($ent['data_pgto'] ?? ''));
        }
        unset($ent);
        foreach ($detalhamento['saidas'] as &$sai) {
            $sai['data_pgto_br'] = $this->formatarDataBr((string) ($sai['data_pgto'] ?? ''));
        }
        unset($sai);
        foreach ($detalhamento['sangrias'] as &$san) {
            $san['data_br'] = $this->formatarDataBr((string) ($san['data'] ?? ''));
        }
        unset($san);

        $config = (new ConfiguracaoSistema())->obter();

        $this->renderizarRelatorio(
            'sistema/painel/rel/detalhamento-caixa',
            [
                'configSistema' => $config,
                'detalhamento' => $detalhamento,
                'dataAberturaBr' => $this->formatarDataBr((string) ($caixa['data_abertura'] ?? '')),
                'dataFechamentoBr' => !empty($caixa['data_fechamento']) ? $this->formatarDataBr((string) $caixa['data_fechamento']) : 'Aberto',
                'dataHoje' => $this->dataExtensoPtBr(),
            ],
            $config,
            'detalhamento_caixa_' . $id . '.pdf'
        );
    }

    public function comissoes(): void
    {
        $usuario = $this->exigirPermissao(['comissoes', 'minhas_comissoes'], false);
        if ($usuario === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $pago = trim($this->parametroRelatorio('pago', ''));
        $funcionarioId = (int) $this->parametroRelatorio('funcionario', '0');

        if (!in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true)) {
            $funcionarioId = (int) ($usuario['id'] ?? 0);
        }

        $comissoes = (new ContaPagar())->listarComissoes($dataInicial, $dataFinal, $pago, $funcionarioId);
        $totalPago = 0.0;
        $totalAPagar = 0.0;
        $qtdPagas = 0;
        $qtdPendentes = 0;

        foreach ($comissoes as &$c) {
            $val = (float) ($c['valor'] ?? 0);
            if ((string) ($c['pago'] ?? 'Não') === 'Sim') {
                $totalPago += $val;
                $qtdPagas++;
                $c['data_pgto_br'] = !empty($c['data_pgto']) ? $this->formatarDataBr((string) $c['data_pgto']) : '-';
            } else {
                $totalAPagar += $val;
                $qtdPendentes++;
                $c['data_pgto_br'] = 'Pendente';
            }
            $c['valor_f'] = $this->formatarMoeda($val);
            $c['data_lanc_br'] = $this->formatarDataBr((string) ($c['data_lanc'] ?? ''));
            $c['data_venc_br'] = $this->formatarDataBr((string) ($c['data_venc'] ?? ''));
        }
        unset($c);

        $funcDados = $funcionarioId > 0 ? (new Usuario())->buscarPorId($funcionarioId) : null;

        $this->renderizarRelatorio(
            'sistema/painel/rel/comissoes',
            [
                'configSistema' => $config,
                'comissoes' => $comissoes,
                'funcionarioDados' => $funcDados,
                'qtdPagas' => $qtdPagas,
                'qtdPendentes' => $qtdPendentes,
                'totalPagoFormatado' => $this->formatarMoeda($totalPago),
                'totalAPagarFormatado' => $this->formatarMoeda($totalAPagar),
                'totalGeralFormatado' => $this->formatarMoeda($totalPago + $totalAPagar),
                'dataHoje' => $this->dataExtensoPtBr(),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
            ],
            $config,
            'comissoes.pdf'
        );
    }

    public function balancoAnual(): void
    {
        if ($this->exigirPermissao('rel_balanco', false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $ano = (int) date('Y');
        $pagarMes = (new ContaPagar())->totaisPagosMensaisPorAno($ano);
        $receberMes = (new ContaReceber())->totaisRecebidosMensaisPorAno($ano);
        $nomesMeses = [
            'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
        ];

        $mesesBalanco = [];
        $totalRec = 0.0;
        $totalPag = 0.0;
        for ($i = 0; $i < 12; $i++) {
            $rec = (float) ($receberMes[$i] ?? 0);
            $pag = (float) ($pagarMes[$i] ?? 0);
            $totalRec += $rec;
            $totalPag += $pag;
            $mesesBalanco[] = [
                'nome' => $nomesMeses[$i],
                'receber' => $rec,
                'pagar' => $pag,
                'saldo' => $rec - $pag,
            ];
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/balanco-anual',
            [
                'configSistema' => $config,
                'anoAtual' => $ano,
                'mesesBalanco' => $mesesBalanco,
                'totalReceberAno' => $totalRec,
                'totalPagarAno' => $totalPag,
                'saldoAno' => $totalRec - $totalPag,
                'dataHoje' => $this->dataExtensoPtBr(),
            ],
            $config,
            'balanco_anual_' . $ano . '.pdf'
        );
    }

    public function anotacoes(): void
    {
        $usuario = $this->exigirPermissao('anotacoes', false);
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $anotacao = (new Anotacao())->buscarPorId($id);
        if ($anotacao === null) {
            http_response_code(404);
            $this->text('Anotação não encontrada.');
            return;
        }

        if ((string) ($anotacao['privado'] ?? 'Não') === 'Sim' && (int) ($anotacao['usuario'] ?? 0) !== (int) ($usuario['id'] ?? 0)) {
            http_response_code(403);
            $this->text('Acesso negado a esta anotação privada.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();

        $this->renderizarRelatorio(
            'sistema/painel/rel/anotacoes',
            [
                'configSistema' => $config,
                'anotacao' => $anotacao,
                'dataCriacaoBr' => $this->formatarDataBr((string) ($anotacao['data'] ?? '')),
                'dataHoje' => $this->dataExtensoPtBr(),
            ],
            $config,
            'anotacao_' . $id . '.pdf'
        );
    }

    public function financeiro(): void
    {
        if ($this->exigirPermissao('rel_financeiro', false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $tipo = trim($this->parametroRelatorio('filtro_tipo', 'receber')) === 'pagar' ? 'pagar' : 'receber';
        $campoData = trim($this->parametroRelatorio('filtro_data', 'data_venc'));
        $referencia = trim($this->parametroRelatorio('filtro_lancamento', ''));
        $pago = trim($this->parametroRelatorio('filtro_pendentes', ''));

        $registros = $tipo === 'pagar'
            ? (new ContaPagar())->listarFinanceiroRelatorio($dataInicial, $dataFinal, $campoData, $referencia, $pago)
            : (new ContaReceber())->listarFinanceiroRelatorio($dataInicial, $dataFinal, $campoData, $referencia, $pago);

        $totalPagas = 0.0;
        $totalPendentes = 0.0;
        $qtdPagas = 0;
        $qtdPendentes = 0;

        foreach ($registros as &$r) {
            $val = (float) (($r['subtotal'] ?? 0) > 0 && ($r['pago'] ?? '') === 'Sim' ? $r['subtotal'] : ($r['valor'] ?? 0));
            if ((string) ($r['pago'] ?? 'Não') === 'Sim') {
                $totalPagas += $val;
                $qtdPagas++;
                $r['data_pgto_br'] = !empty($r['data_pgto']) ? $this->formatarDataBr((string) $r['data_pgto']) : '-';
            } else {
                $totalPendentes += $val;
                $qtdPendentes++;
                $r['data_pgto_br'] = 'Pendente';
            }
            $r['data_venc_br'] = $this->formatarDataBr((string) ($r['data_venc'] ?? ''));
        }
        unset($r);

        $this->renderizarRelatorio(
            'sistema/painel/rel/financeiro',
            [
                'configSistema' => $config,
                'registros' => $registros,
                'tituloTipo' => $tipo === 'pagar' ? 'SAÍDAS / DESPESAS' : 'ENTRADAS / GANHOS',
                'totalPagas' => $totalPagas,
                'totalPendentes' => $totalPendentes,
                'qtdPagas' => $qtdPagas,
                'qtdPendentes' => $qtdPendentes,
                'dataHoje' => $this->dataExtensoPtBr(),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
            ],
            $config,
            'financeiro.pdf'
        );
    }

    public function sinteticoDespesas(): void
    {
        if ($this->exigirPermissao('rel_sintetico_despesas', false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $campoData = trim($this->parametroRelatorio('filtro_data', 'data_venc'));
        $agruparPor = trim($this->parametroRelatorio('filtro_lancamento', 'fornecedor')) === 'funcionario' ? 'funcionario' : 'fornecedor';
        $pago = trim($this->parametroRelatorio('filtro_pendentes', ''));

        $linhas = (new ContaPagar())->listarSinteticoDespesas($dataInicial, $dataFinal, $campoData, $agruparPor, $pago);
        $totalGeral = 0.0;
        foreach ($linhas as $l) {
            $totalGeral += (float) ($l['total_valor'] ?? 0);
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/sintetico-despesas',
            [
                'configSistema' => $config,
                'linhas' => $linhas,
                'labelGrupo' => $agruparPor === 'funcionario' ? 'FUNCIONÁRIOS' : 'FORNECEDORES',
                'totalGeral' => $totalGeral,
                'dataHoje' => $this->dataExtensoPtBr(),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
            ],
            $config,
            'sintetico_despesas.pdf'
        );
    }

    public function sinteticoRecebimentos(): void
    {
        if ($this->exigirPermissao('rel_sintetico_receber', false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->parametroRelatorio('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->parametroRelatorio('dataFinal', $hoje), $hoje);
        $campoData = trim($this->parametroRelatorio('filtro_data', 'data_venc'));
        $pago = trim($this->parametroRelatorio('filtro_pendentes', ''));

        $linhas = (new ContaReceber())->listarSinteticoRecebimentos($dataInicial, $dataFinal, $campoData, $pago);
        $totalGeral = 0.0;
        foreach ($linhas as $l) {
            $totalGeral += (float) ($l['total_valor'] ?? 0);
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/sintetico-recebimentos',
            [
                'configSistema' => $config,
                'linhas' => $linhas,
                'totalGeral' => $totalGeral,
                'dataHoje' => $this->dataExtensoPtBr(),
                'textoApuracao' => $this->textoApuracao($dataInicial, $dataFinal),
            ],
            $config,
            'sintetico_recebimentos.pdf'
        );
    }

    public function sinteticoInadimplentes(): void
    {
        if ($this->exigirPermissao(['rel_sintetico_receber', 'receber'], false) === null) {
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $inadimplentes = (new ContaReceber())->listarClientesInadimplentes();
        $totalGeral = 0.0;
        foreach ($inadimplentes as $in) {
            $totalGeral += (float) ($in['total_debito'] ?? 0);
        }

        $this->renderizarRelatorio(
            'sistema/painel/rel/sintetico-inadimplentes',
            [
                'configSistema' => $config,
                'inadimplentes' => $inadimplentes,
                'totalGeral' => $totalGeral,
                'dataHoje' => $this->dataExtensoPtBr(),
            ],
            $config,
            'clientes_inadimplentes.pdf'
        );
    }

    public function excelClientes(): void
    {
        if ($this->exigirPermissao('clientes', false) === null) {
            return;
        }

        $clientes = (new Cliente())->listarParaExcel();
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="clientes_' . date('Y-m-d') . '.xls"');
        }

        echo "\xEF\xBB\xBF<table border=\"1\"><tr>"
            . '<th>Nome</th><th>Telefone</th><th>CPF</th><th>Email</th><th>Data Cadastro</th>'
            . '<th>Rua</th><th>Número</th><th>CEP</th><th>Bairro</th><th>Cidade</th><th>Estado</th><th>Complemento</th>'
            . '</tr>';
        foreach ($clientes as $c) {
            $esc = static function (mixed $v): string {
                $str = (string) $v;
                if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
                    $str = "'" . $str;
                }
                return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
            };
            echo '<tr>'
                . '<td>' . $esc($c['nome'] ?? '') . '</td>'
                . '<td>' . $esc($c['telefone'] ?? '') . '</td>'
                . '<td>' . $esc($c['cpf'] ?? '') . '</td>'
                . '<td>' . $esc($c['email'] ?? '') . '</td>'
                . '<td>' . $esc($this->formatarDataBr((string) ($c['data'] ?? ''))) . '</td>'
                . '<td>' . $esc($c['rua'] ?? '') . '</td>'
                . '<td>' . $esc($c['numero'] ?? '') . '</td>'
                . '<td>' . $esc($c['cep'] ?? '') . '</td>'
                . '<td>' . $esc($c['bairro'] ?? '') . '</td>'
                . '<td>' . $esc($c['cidade'] ?? '') . '</td>'
                . '<td>' . $esc($c['estado'] ?? '') . '</td>'
                . '<td>' . $esc($c['complemento'] ?? '') . '</td>'
                . '</tr>';
        }
        echo '</table>';
    }

    public function impRecibo(): void
    {
        if ($this->exigirPermissao('receber', false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $conta = (new ContaReceber())->buscarParaRecibo($id);
        if ($conta === null) {
            http_response_code(404);
            $this->text('Conta a receber não encontrada.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $dataPgto = !empty($conta['data_pgto']) ? $this->formatarDataBr((string) $conta['data_pgto']) : date('d/m/Y');

        $this->view->render('sistema/painel/rel/imp-recibo', [
            'configSistema' => $config,
            'conta' => $conta,
            'dataPgtoBr' => $dataPgto,
        ]);
    }

    public function impReciboPagar(): void
    {
        if ($this->exigirPermissao('pagar', false) === null) {
            return;
        }

        $id = (int) $this->parametroRelatorio('id', '0');
        $conta = (new ContaPagar())->buscarParaRecibo($id);
        if ($conta === null) {
            http_response_code(404);
            $this->text('Conta a pagar não encontrada.');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $dataPgto = !empty($conta['data_pgto']) ? $this->formatarDataBr((string) $conta['data_pgto']) : date('d/m/Y');

        $this->view->render('sistema/painel/rel/imp-recibo-pagar', [
            'configSistema' => $config,
            'conta' => $conta,
            'dataPgtoBr' => $dataPgto,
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
