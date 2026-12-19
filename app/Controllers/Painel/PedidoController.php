<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Database;
use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Usuario;
use App\Models\Venda;
use App\Services\MercadoPagoPixService;
use App\Services\WhatsAppService;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class PedidoController extends BasePainelController
{
    public function listar(): void
    {
        $dados = $this->prepararListagemPedidos();
        if ($dados === null) {
            return;
        }

        $this->view->render('sistema/painel/paginas/pedidos/listar', $dados);
    }

    public function listarEsteira(): void
    {
        $dados = $this->prepararListagemPedidos();
        if ($dados === null) {
            return;
        }

        $this->view->render('sistema/painel/paginas/pedidos/listar-esteira', $dados);
    }

    public function listarMesa(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $statusFiltro = trim($this->request->postString('status'));
        $ultPedido = trim($this->request->postString('ult_pedido'));

        $carrinhoModel = new Carrinho();
        $resumo = $carrinhoModel->resumoPedidosMesa();
        $itens = $carrinhoModel->listarPedidosMesa($statusFiltro);

        $tocarAudio = ($ultPedido !== '' && (int) $ultPedido < $resumo['id_ult_pedido'])
            || ($ultPedido === '' && $resumo['id_ult_pedido'] > 0);

        foreach ($itens as &$it) {
            $statusAtual = (string) ($it['status'] ?? '');
            if ($statusAtual === 'Aguardando') {
                $it['classe_alerta'] = 'text-danger';
                $it['titulo_link'] = 'Mudar para Preparando!';
                $it['cor_icone_link'] = 'text-primary';
                $it['acao_link'] = 'Preparando';
            } elseif ($statusAtual === 'Preparando') {
                $it['classe_alerta'] = 'text-primary';
                $it['titulo_link'] = 'Mudar para Pronto!';
                $it['cor_icone_link'] = 'text-verde';
                $it['acao_link'] = 'Pronto';
            } else {
                $it['classe_alerta'] = 'text-verde';
                $it['titulo_link'] = 'Mudar para Finalizado!';
                $it['cor_icone_link'] = 'text-verde';
                $it['acao_link'] = 'Finalizado';
            }
        }
        unset($it);

        $this->view->render('sistema/painel/paginas/pedidos/listar-mesa', [
            'itens' => $itens,
            'totalPedidos' => $resumo['total_pedidos'],
            'totalAguardando' => $resumo['total_aguardando'],
            'totalPreparando' => $resumo['total_preparando'],
            'totalPronto' => $resumo['total_pronto'],
            'idUltPedido' => $resumo['id_ult_pedido'],
            'tocarAudio' => $tocarAudio,
        ]);
    }

    public function mudarStatusMesa(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao'));

        if ($id > 0 && $acao !== '') {
            (new Carrinho())->mudarStatusItemMesa($id, $acao);
        }

        $this->text('Alterado com Sucesso***');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function prepararListagemPedidos(): ?array
    {
        if ($this->exigirAutenticacao() === null) {
            return null;
        }

        $statusFiltro = trim($this->request->postString('status'));
        $ultPedido = trim($this->request->postString('ult_pedido'));

        $model = new Venda();
        $resumo = $model->resumoPedidosHoje();
        $pedidos = $model->listarPedidosHoje($statusFiltro);
        $config = (new ConfiguracaoSistema())->obter();
        $previsaoEntrega = max(0, (int) ($config['previsao_entrega'] ?? 50));
        $impressaoAutomatica = (string) ($config['impressao_automatica'] ?? 'Não');
        $horaAtual = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('H:i');

        $tocarAudio = ($ultPedido !== '' && (int) $ultPedido < $resumo['id_ult_pedido'])
            || ($ultPedido === '' && $resumo['id_ult_pedido'] > 0);
        $idsImpressao = '';
        $pixService = new MercadoPagoPixService();
        $temTokenPix = $pixService->possuiToken();

        foreach ($pedidos as &$p) {
            $id = (int) ($p['id'] ?? 0);
            $statusAtual = (string) ($p['status'] ?? '');
            $pago = (string) ($p['pago'] ?? 'Não');
            $refApi = trim((string) ($p['ref_api'] ?? ''));

            // Verifica pagamento Pix pendente via API Mercado Pago (Módulo 18)
            if ($temTokenPix && $refApi !== '' && $pago !== 'Sim' && $id > 0) {
                if ($pixService->verificarStatus($refApi) === 'approved') {
                    $model->marcarPagoPix($id);
                    $p['pago'] = 'Sim';
                    $p['tipo_pgto'] = 'Pix';
                    $pago = 'Sim';
                }
            }
            $obs = trim((string) ($p['obs'] ?? ''));
            $entrega = trim((string) ($p['entrega'] ?? 'Delivery'));
            $hora = (string) ($p['hora'] ?? '00:00:00');
            $telefoneCliente = (string) ($p['telefone_cliente'] ?? '');
            $impressao = (string) ($p['impressao'] ?? '');
            $troco = (float) ($p['troco'] ?? 0);

            $p['numero_pedido'] = (int) ($p['pedido'] ?? 0) > 0 ? (int) $p['pedido'] : $id;
            $p['valor_formatado'] = $this->formatarMoeda((float) ($p['valor'] ?? 0));
            $p['total_pago_formatado'] = $this->formatarMoeda((float) ($p['total_pago'] ?? 0));
            $p['troco_formatado'] = $this->formatarMoeda($troco);
            $p['taxa_entrega_formatada'] = $this->formatarMoeda((float) ($p['taxa_entrega'] ?? 0));
            $p['data_formatada'] = $this->formatarDataBr((string) ($p['data'] ?? ''));
            $p['hora_curta'] = substr($hora, 0, 5);
            $p['nome_cliente_curto'] = mb_strimwidth((string) ($p['nome_cliente'] ?? ''), 0, 16, '...', 'UTF-8');
            $p['classe_troco'] = $troco <= 0 ? 'ocultar' : '';

            $horaTs = strtotime($hora);
            $horaPedido = $horaTs !== false
                ? date('H:i', strtotime("+{$previsaoEntrega} minutes", $horaTs))
                : substr($hora, 0, 5);
            $p['hora_pedido'] = $horaPedido;
            $p['classe_hora'] = $horaPedido < $horaAtual ? 'text-danger' : '';
            $p['row_atrasado'] = $horaPedido < $horaAtual;

            $p['whatsapp_cliente'] = '55' . (string) preg_replace('/[ ()-]+/', '', $telefoneCliente);
            $p['entrega'] = $entrega !== '' ? $entrega : 'Delivery';

            if ($p['entrega'] === 'Delivery') {
                $p['classe_entrega'] = 'text-danger';
            } elseif ($p['entrega'] === 'Retirar') {
                $p['classe_entrega'] = 'text-primary';
            } else {
                $p['classe_entrega'] = 'text-verde';
            }

            if ($statusAtual === 'Iniciado') {
                $p['classe_alerta'] = 'text-primary';
                $p['titulo_link'] = 'Mudar para Aceito!';
                $p['cor_icone_link'] = 'text-danger';
                $p['acao_link'] = 'Aceito';
            } elseif ($statusAtual === 'Aceito') {
                $p['classe_alerta'] = 'text-info';
                $p['titulo_link'] = 'Mudar para Preparando!';
                $p['cor_icone_link'] = 'text-info';
                $p['acao_link'] = 'Preparando';
            } elseif ($statusAtual === 'Preparando') {
                $p['classe_alerta'] = 'text-danger';
                $p['titulo_link'] = 'Mudar para Entrega!';
                $p['cor_icone_link'] = 'text-laranja';
                $p['acao_link'] = 'Entrega';
            } else {
                $p['classe_alerta'] = 'text-laranja';
                $p['titulo_link'] = 'Mudar para Finalizado!';
                $p['cor_icone_link'] = 'text-verde';
                $p['acao_link'] = 'Finalizado';
            }

            $p['classe_excluir'] = $pago === 'Sim' ? 'ocultar' : '';
            $p['visivel_baixa'] = $pago === 'Sim' ? 'ocultar' : '';
            $p['classe_pago'] = $pago === 'Sim' ? 'text-verde' : 'text-danger';
            $p['texto_pago'] = $pago === 'Sim' ? '(Pago)' : '';
            $p['classe_info'] = $obs !== '' ? 'text-laranja' : 'text-secondary';

            if ($statusAtual === 'Iniciado' && $impressaoAutomatica === 'Site' && $impressao !== 'Sim' && $id > 0) {
                $idsImpressao .= $id . '-';
                $model->marcarImpresso($id);
            }
        }
        unset($p);

        return [
            'pedidos' => $pedidos,
            'totalPedidos' => $resumo['total_pedidos'],
            'totalIni' => $resumo['total_ini'],
            'totalAce' => $resumo['total_ace'],
            'totalPrep' => $resumo['total_prep'],
            'totalEnt' => $resumo['total_ent'],
            'idUltPedido' => $resumo['id_ult_pedido'],
            'totalDosItensPedidos' => $model->contarPedidosIniciadosHoje(),
            'idsImpressao' => $idsImpressao,
            'tocarAudio' => $tocarAudio,
            'statusWhatsapp' => (string) ($config['status_whatsapp'] ?? 'Sim'),
            'impressaoAutomatica' => $impressaoAutomatica,
        ];
    }

    public function listarPedido(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $pedido = (new Venda())->buscarPorIdComCliente($id);
        if ($pedido === null) {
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

        $entregaExibicao = (string) ($pedido['entrega'] ?? 'Delivery');
        if ($entregaExibicao === 'Retirar') {
            $entregaExibicao = 'Retirar no Local';
        } elseif ($entregaExibicao === 'Consumir Local') {
            $entregaExibicao = 'Consumir no Local';
        }

        $this->view->render('sistema/painel/paginas/pedidos/listar-pedido', [
            'pedido' => $pedido,
            'itens' => $itens,
            'entregaExibicao' => $entregaExibicao,
            'fonteComprovante' => (int) ($config['fonte_comprovante'] ?? 11),
            'valorFormatado' => $this->formatarMoeda($valor),
            'totalPagoFormatado' => $this->formatarMoeda($totalPago),
            'trocoFormatado' => $this->formatarMoeda($troco),
            'taxaEntregaFormatada' => $this->formatarMoeda($taxaEntrega),
            'valorDosItensFormatado' => $this->formatarMoeda($valorDosItens),
        ]);
    }

    public function baixar(): void
    {
        $usuario = $this->exigirPermissao(['pedidos', 'pedidos_esteira', 'pedidos_mesa']);
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $pgto = trim($this->request->postString('pgto'));
        if ($id > 0) {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            try {
                $stmtLock = $pdo->prepare('SELECT id, pedido, cliente, valor, pago, entrega, tipo_pedido, tipo_pgto FROM vendas WHERE id = :id FOR UPDATE');
                $stmtLock->execute([':id' => $id]);
                $pedido = $stmtLock->fetch();

                if (is_array($pedido)) {
                    (new Venda())->baixar($id, (int) $usuario['id'], $pgto !== '' ? $pgto : null);

                    if ((string) ($pedido['pago'] ?? 'Não') !== 'Sim') {
                        $entrega = trim((string) ($pedido['entrega'] ?? 'Delivery'));
                        $tipoPedido = trim((string) ($pedido['tipo_pedido'] ?? ''));
                        $ref = $tipoPedido !== '' ? $tipoPedido : ($entrega !== '' ? $entrega : 'Delivery');
                        $formaFinal = $pgto !== '' ? $pgto : (string) ($pedido['tipo_pgto'] ?? 'Dinheiro');
                        (new ContaReceber())->registrarRecebimentoVenda([
                            'descricao' => $ref . ' - Pedido #' . ((int) ($pedido['pedido'] ?? 0) ?: $id),
                            'cliente' => (int) ($pedido['cliente'] ?? 0),
                            'valor' => (float) ($pedido['valor'] ?? 0),
                            'forma_pgto' => $formaFinal,
                            'referencia' => $ref,
                            'usuario_id' => (int) $usuario['id'],
                            'id_ref' => $id,
                        ]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        $this->text('Baixado com Sucesso');
    }

    public function desconto(): void
    {
        if ($this->exigirPermissao(['pedidos', 'pedidos_esteira', 'pedidos_mesa']) === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $valor = max(0.0, $this->parseDecimal($this->request->postString('valor', '0')));
        if ($id > 0) {
            $ok = (new Venda())->aplicarDesconto($id, $valor);
            if (!$ok) {
                $this->text('Não é possível aplicar desconto em um pedido já pago ou inexistente!');
                return;
            }
        }

        $this->text('Baixado com Sucesso');
    }

    public function mudarStatus(): void
    {
        $usuario = $this->exigirPermissao(['pedidos', 'pedidos_esteira', 'pedidos_mesa']);
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao'));
        $telefone = trim($this->request->postString('telefone'));
        $total = trim($this->request->postString('total'));
        $pagamento = trim($this->request->postString('pagamento'));
        $texto = trim($this->request->postString('texto'));

        if ($id > 0 && $acao !== '') {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            try {
                $stmtLock = $pdo->prepare('SELECT id, pedido, cliente, valor, pago, entrega, tipo_pedido, tipo_pgto FROM vendas WHERE id = :id FOR UPDATE');
                $stmtLock->execute([':id' => $id]);
                $pedidoAntes = $stmtLock->fetch();

                if (is_array($pedidoAntes)) {
                    (new Venda())->mudarStatus($id, $acao, (int) $usuario['id']);

                    if ($acao === 'Finalizado' && (string) ($pedidoAntes['pago'] ?? 'Não') !== 'Sim') {
                        $entrega = trim((string) ($pedidoAntes['entrega'] ?? 'Delivery'));
                        $tipoPedido = trim((string) ($pedidoAntes['tipo_pedido'] ?? ''));
                        $ref = $tipoPedido !== '' ? $tipoPedido : ($entrega !== '' ? $entrega : 'Delivery');
                        (new ContaReceber())->registrarRecebimentoVenda([
                            'descricao' => $ref . ' - Pedido #' . ((int) ($pedidoAntes['pedido'] ?? 0) ?: $id),
                            'cliente' => (int) ($pedidoAntes['cliente'] ?? 0),
                            'valor' => (float) ($pedidoAntes['valor'] ?? 0),
                            'forma_pgto' => (string) ($pedidoAntes['tipo_pgto'] ?? 'Dinheiro'),
                            'referencia' => $ref,
                            'usuario_id' => (int) $usuario['id'],
                            'id_ref' => $id,
                        ]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $config = (new ConfiguracaoSistema())->obter();
            if ((string) ($config['status_whatsapp'] ?? '') === 'Api' && $acao === 'Entrega' && $telefone !== '') {
                $mensagem = '*Atenção:* ' . $texto . '%0A';
                $mensagem .= '*Total:* R$ ' . $total . '%0A';
                $mensagem .= '*Pagamento:* ' . $pagamento . '%0A';
                (new WhatsAppService())->enviarTexto(
                    (string) ($config['instancia'] ?? ''),
                    (string) ($config['token'] ?? ''),
                    $telefone,
                    $mensagem,
                    (string) ($config['seletor_api'] ?? 'menuia')
                );
            }
        }

        $this->text('Alterado com Sucesso***');
    }

    public function definirEntregador(): void
    {
        $usuario = $this->exigirPermissao(['pedidos', 'pedidos_esteira']);
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $entregador = (int) $this->request->postString('entregador', '0');

        if ($id > 0) {
            $vendaModel = new Venda();
            $pdo = Database::connection();
            $pdo->beginTransaction();
            try {
                $vendaModel->definirEntregador($id, $entregador);
                $pedido = $vendaModel->buscarPorIdComCliente($id);

                // Lança/atualiza comissão de entrega em Contas a Pagar para o entregador (Módulo 18)
                if ($entregador > 0 && $pedido !== null) {
                    $taxaEntrega = (float) ($pedido['taxa_entrega'] ?? 0);
                    $nPedidoCom = (int) ($pedido['pedido'] ?? 0) > 0 ? (int) $pedido['pedido'] : $id;
                    if ($taxaEntrega > 0) {
                        (new ContaPagar())->lancarComissaoEntregador(
                            $entregador,
                            $taxaEntrega,
                            (int) $usuario['id'],
                            $nPedidoCom
                        );
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $config = (new ConfiguracaoSistema())->obter();
            if ((string) ($config['status_whatsapp'] ?? '') === 'Api' && $entregador > 0) {
                $entregadorRow = (new Usuario())->buscarPorId($entregador);
                $telEntregador = trim((string) ($entregadorRow['telefone'] ?? ''));

                if ($pedido !== null && $telEntregador !== '') {
                    $nPedido = (int) ($pedido['pedido'] ?? 0) > 0 ? (int) $pedido['pedido'] : $id;
                    $telWhats = WhatsAppService::formatarTelefoneWhats($telEntregador);
                    $valorF = $this->formatarMoeda((float) ($pedido['valor'] ?? 0));
                    $previsaoMin = max(0, (int) ($config['previsao_entrega'] ?? 50));
                    $horaTs = strtotime((string) ($pedido['hora'] ?? 'now'));
                    $horaPrevisao = $horaTs !== false
                        ? date('H:i', strtotime("+{$previsaoMin} minutes", $horaTs))
                        : '';

                    $mensagem = '*----------NOVA ENTREGA----------* %0A%0A';
                    $mensagem .= '*Pedido:* ' . $nPedido . '%0A';
                    $mensagem .= '*Cliente:* ' . (string) ($pedido['nome_cliente'] ?? '') . '%0A';
                    $mensagem .= '*Telefone:* ' . (string) ($pedido['telefone_cliente'] ?? '') . '%0A';
                    $mensagem .= '*Valor:* R$ ' . $valorF . '%0A';
                    $mensagem .= '*Pagamento:* ' . (string) ($pedido['tipo_pgto'] ?? '') . '%0A';
                    if ($horaPrevisao !== '') {
                        $mensagem .= '*Previsão Entrega:* ' . $horaPrevisao . '%0A';
                    }
                    $mensagem .= '%0A________________________________%0A%0A';
                    $mensagem .= '*_Detalhes do Pedido_* %0A';

                    $itensPedido = (new Carrinho())->listarItensPorPedido($id);
                    foreach ($itensPedido as $it) {
                        $sigla = trim((string) ($it['sigla_variacao'] ?? ''));
                        $mensagem .= '%0A✅' . (int) ($it['quantidade'] ?? 1) . ' - ' . (string) ($it['nome_produto'] ?? '') . ($sigla !== '' ? ' ' . $sigla : '') . '%0A';
                        if (!empty($it['nome_borda'])) {
                            $mensagem .= ' - ' . (string) $it['nome_borda'] . '%0A';
                        }
                        if (!empty($it['adicionais'])) {
                            $qtdAdc = count($it['adicionais']);
                            $mensagem .= ' *' . $qtdAdc . ($qtdAdc > 1 ? ' Tipos de Adicionais' : ' Tipo de Adicional') . '* %0A';
                            foreach ($it['adicionais'] as $adc) {
                                $qAdc = max(1, (int) ($adc['quantidade'] ?? 1));
                                $mensagem .= '```(' . $qAdc . ') ' . (string) ($adc['nome'] ?? '') . '```%0A';
                            }
                        }
                        foreach (($it['grades_selecionadas'] ?? []) as $gr) {
                            $itensTxt = [];
                            foreach (($gr['itens'] ?? []) as $gi) {
                                $prefixoQtd = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ')' : '';
                                $itensTxt[] = $prefixoQtd . (string) ($gi['texto'] ?? '');
                            }
                            if ($itensTxt !== []) {
                                $mensagem .= '*' . (string) ($gr['nome_comprovante'] ?? '') . '* %0A```' . implode(', ', $itensTxt) . '```%0A';
                            }
                        }
                        if (!empty($it['obs'])) {
                            $mensagem .= ' ```Observações: ' . (string) $it['obs'] . '```%0A';
                        }
                    }

                    $obsPedido = trim((string) ($pedido['obs'] ?? ''));
                    if ($obsPedido !== '') {
                        $mensagem .= '%0A*Observações do Pedido*%0A_' . $obsPedido . '_%0A';
                    }

                    if ((string) ($pedido['entrega'] ?? '') === 'Delivery') {
                        $end = trim(
                            (string) ($pedido['rua_cliente'] ?? '') . ' ' .
                            (string) ($pedido['numero_cliente'] ?? '') . ' ' .
                            (string) ($pedido['complemento_cliente'] ?? '') . ' ' .
                            (string) ($pedido['bairro_cliente'] ?? '') . ' ' .
                            (string) ($pedido['cidade_cliente'] ?? '')
                        );
                        $mensagem .= '%0A*Endereço do Cliente*%0A_' . $end . '_';
                    }

                    (new WhatsAppService())->enviarTexto(
                        (string) ($config['instancia'] ?? ''),
                        (string) ($config['token'] ?? ''),
                        $telWhats,
                        $mensagem,
                        (string) ($config['seletor_api'] ?? 'menuia')
                    );
                }
            }
        }

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Venda())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
