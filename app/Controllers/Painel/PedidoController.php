<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;
use App\Models\Venda;
use DateTimeImmutable;
use DateTimeZone;

final class PedidoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $statusFiltro = trim($this->request->postString('status'));
        $ultPedido = trim($this->request->postString('ult_pedido'));

        $model = new Venda();
        $resumo = $model->resumoPedidosHoje();
        $pedidos = $model->listarPedidosHoje($statusFiltro);
        $config = (new ConfiguracaoSistema())->obter();
        $previsaoEntrega = max(0, (int) ($config['previsao_entrega'] ?? 50));
        $horaAtual = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('H:i');

        $tocarAudio = ($ultPedido !== '' && (int) $ultPedido < $resumo['id_ult_pedido']);

        foreach ($pedidos as &$p) {
            $statusAtual = (string) ($p['status'] ?? '');
            $pago = (string) ($p['pago'] ?? 'Não');
            $obs = trim((string) ($p['obs'] ?? ''));
            $entrega = trim((string) ($p['entrega'] ?? 'Delivery'));
            $hora = (string) ($p['hora'] ?? '00:00:00');
            $telefoneCliente = (string) ($p['telefone_cliente'] ?? '');

            $p['valor_formatado'] = $this->formatarMoeda((float) ($p['valor'] ?? 0));
            $p['total_pago_formatado'] = $this->formatarMoeda((float) ($p['total_pago'] ?? 0));
            $p['troco_formatado'] = $this->formatarMoeda((float) ($p['troco'] ?? 0));
            $p['taxa_entrega_formatada'] = $this->formatarMoeda((float) ($p['taxa_entrega'] ?? 0));
            $p['data_formatada'] = $this->formatarDataBr((string) ($p['data'] ?? ''));

            $horaTs = strtotime($hora);
            $horaPedido = $horaTs !== false
                ? date('H:i', strtotime("+{$previsaoEntrega} minutes", $horaTs))
                : substr($hora, 0, 5);
            $p['hora_pedido'] = $horaPedido;
            $p['classe_hora'] = $horaPedido < $horaAtual ? 'text-danger' : '';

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
                $p['titulo_link'] = 'Mudar para Preparando!';
                $p['cor_icone_link'] = 'text-danger';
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
            $p['classe_info'] = $obs !== '' ? 'text-laranja' : 'text-secondary';
        }
        unset($p);

        $this->view->render('sistema/painel/paginas/pedidos/listar', [
            'pedidos' => $pedidos,
            'totalPedidos' => $resumo['total_pedidos'],
            'totalIni' => $resumo['total_ini'],
            'totalPrep' => $resumo['total_prep'],
            'totalEnt' => $resumo['total_ent'],
            'idUltPedido' => $resumo['id_ult_pedido'],
            'tocarAudio' => $tocarAudio,
            'statusWhatsapp' => (string) ($config['status_whatsapp'] ?? 'Sim'),
            'impressaoAutomatica' => (string) ($config['impressao_automatica'] ?? 'Não'),
        ]);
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
        $valorDosItens = max(0.0, $valor - $taxaEntrega);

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
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $pgto = trim($this->request->postString('pgto'));
        if ($id > 0) {
            (new Venda())->baixar($id, (int) $usuario['id'], $pgto !== '' ? $pgto : null);
        }

        $this->text('Baixado com Sucesso');
    }

    public function mudarStatus(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao'));

        if ($id > 0 && $acao !== '') {
            (new Venda())->mudarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    public function definirEntregador(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $entregador = (int) $this->request->postString('entregador', '0');

        if ($id > 0) {
            (new Venda())->definirEntregador($id, $entregador);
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
