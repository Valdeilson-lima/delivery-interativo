<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\AberturaMesa;
use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;
use App\Models\Mesa;

final class NovoPedidoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $mesas = (new Mesa())->listarOrdenadoPorId();
        $aberturaModel = new AberturaMesa();
        $carrinhoModel = new Carrinho();
        $config = (new ConfiguracaoSistema())->obter();
        $comissaoPerc = (int) ($config['comissao_garcon'] ?? 10);
        $couvertUnit = (float) ($config['couvert'] ?? 0);

        $cards = [];
        foreach ($mesas as $m) {
            $mesaId = (int) ($m['id'] ?? 0);
            $nome = (string) ($m['nome'] ?? '');
            $ativo = (string) ($m['ativo'] ?? 'Sim');
            $status = (string) ($m['status'] ?? 'Fechada');

            $abertura = $aberturaModel->buscarAbertaPorMesa($mesaId);
            $aberta = $abertura !== null;
            $idAbertura = $aberta ? (int) ($abertura['id'] ?? 0) : 0;
            $cliente = $aberta ? (string) ($abertura['cliente'] ?? '') : '';
            $garconId = $aberta ? (int) ($abertura['garcon'] ?? 0) : 0;
            $nomeGarcon = $aberta && trim((string) ($abertura['nome_garcon'] ?? '')) !== ''
                ? '(' . trim((string) $abertura['nome_garcon']) . ')'
                : '';
            $obs = $aberta ? trim((string) ($abertura['obs'] ?? '')) : '';
            $obsF = $obs !== '' ? "({$obs})" : '';
            $pessoas = $aberta ? max(1, (int) ($abertura['pessoas'] ?? 1)) : 0;
            $horarioRaw = $aberta ? (string) ($abertura['horario_abertura'] ?? '') : '';
            $horarioF = $horarioRaw !== '' ? substr($horarioRaw, 0, 5) : '';

            if ($ativo !== 'Sim') {
                $imagemMesa = 'mesa_inativa.png';
                $statusTexto = '(Inativa)';
                $statusCor = 'gray';
            } elseif ($aberta || $status === 'Aberta') {
                $imagemMesa = 'mesa_vermelha.png';
                $statusTexto = $horarioF;
                $statusCor = 'red';
                $status = 'Aberta';
            } else {
                $imagemMesa = 'mesa_verde.png';
                $statusTexto = '(Disponível)';
                $statusCor = 'green';
                $status = 'Fechada';
            }

            $totalMesa = ($aberta && $idAbertura > 0) ? $carrinhoModel->somarTotalPorMesa($idAbertura) : 0.0;
            $totalComissao = ($comissaoPerc > 0 && $totalMesa > 0)
                ? round(($totalMesa * $comissaoPerc) / 100, 2)
                : 0.0;
            $totalCouvert = ($aberta && $couvertUnit > 0) ? round($pessoas * $couvertUnit, 2) : 0.0;
            $subtotal = round($totalMesa + $totalComissao + $totalCouvert, 2);

            $cards[] = [
                'id' => $mesaId,
                'nome' => $nome,
                'ativo' => $ativo,
                'status' => $status,
                'aberta' => $aberta,
                'id_abertura' => $idAbertura,
                'cliente' => $cliente,
                'garcon' => $garconId,
                'nome_garcon' => $nomeGarcon,
                'obs' => $obs,
                'obs_f' => $obsF,
                'pessoas' => $pessoas,
                'imagem_mesa' => $imagemMesa,
                'status_texto' => $statusTexto,
                'status_cor' => $statusCor,
                'total_mesa' => $totalMesa,
                'total_mesa_formatado' => $this->formatarMoeda($totalMesa),
                'total_comissao' => $totalComissao,
                'total_couvert' => $totalCouvert,
                'subtotal' => $subtotal,
            ];
        }

        $this->view->render('sistema/painel/paginas/novo_pedido/listar', [
            'mesasCards' => $cards,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $mesaId = (int) $this->request->postString('id', '0');
        $idAbertura = (int) $this->request->postString('id_ab', '0');
        $cliente = trim($this->request->postString('nome'));
        $garconId = (int) $this->request->postString('garcon', '0');
        $obs = trim($this->request->postString('obs'));
        $pessoas = max(1, (int) $this->request->postString('pessoas', '1'));

        if ($cliente === '') {
            $this->text('Informe o Nome do Cliente!');
            return;
        }
        if ($idAbertura <= 0 && $mesaId <= 0) {
            $this->text('Mesa inválida!');
            return;
        }

        (new AberturaMesa())->abrirOuAtualizar($idAbertura, $mesaId, $cliente, $garconId, $obs, $pessoas);
        $this->text('Salvo com Sucesso');
    }

    public function listarCarrinho(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idAbertura = (int) $this->request->postString('id', '0');
        $itens = $idAbertura > 0 ? (new Carrinho())->listarItensPorMesa($idAbertura) : [];

        $totalCarrinho = 0.0;
        foreach ($itens as $it) {
            $totalCarrinho += (float) ($it['total_item'] ?? 0);
        }

        $this->view->render('sistema/painel/paginas/novo_pedido/listar-carrinho', [
            'itens' => $itens,
            'totalItens' => count($itens),
            'totalCarrinhoFormatado' => $this->formatarMoeda($totalCarrinho),
        ]);
    }

    public function excluirCarrinho(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Carrinho())->excluirPorId($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function fechamento(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $idAbertura = (int) $this->request->postString('id_ab', '0');
        $mesaId = (int) $this->request->postString('id', '0');
        $garconId = (int) $this->request->postString('garcon', '0');
        $obs = trim($this->request->postString('obs'));
        $formaPgto = trim($this->request->postString('forma_pgto', 'Dinheiro'));

        $totalItens = $this->parseDecimal($this->request->postString('total_itens', '0'));
        $comissao = $this->parseDecimal($this->request->postString('comissao', '0'));
        $couvert = $this->parseDecimal($this->request->postString('couvert', '0'));
        $subtotal = $this->parseDecimal($this->request->postString('subtotal', '0'));
        if ($subtotal <= 0) {
            $subtotal = round($totalItens + $comissao + $couvert, 2);
        }

        if ($idAbertura <= 0) {
            $this->text('Abertura de mesa inválida!');
            return;
        }

        (new AberturaMesa())->fechar(
            $idAbertura,
            $mesaId,
            $garconId,
            $totalItens,
            $comissao,
            $couvert,
            $subtotal,
            $formaPgto,
            $obs,
            (int) $usuario['id']
        );

        $this->text('Salvo com Sucesso');
    }
}
