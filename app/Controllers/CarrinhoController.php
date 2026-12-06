<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Bairro;
use App\Models\Carrinho;
use App\Models\Cliente;
use App\Models\ConfiguracaoSistema;
use App\Models\Cupom;
use App\Models\ItemTemporario;
use App\Models\Mesa;
use App\Models\Produto;
use App\Models\Variacao;
use App\Models\Venda;
use DateTimeImmutable;
use DateTimeZone;

final class CarrinhoController extends Controller
{
    public function index(): void
    {
        (new Carrinho())->obterOuCriarSessao();

        $this->render('carrinho/index');
    }

    public function buscarNomeClienteAjax(): void
    {
        $telefone = trim($this->request->postString('tel'));
        if ($telefone === '') {
            $this->text('');
            return;
        }

        $cliente = (new Cliente())->buscarPorTelefone($telefone);
        if ($cliente === null) {
            $this->text('*******0**0,00**');
            return;
        }

        $bairro = (string) ($cliente['bairro'] ?? '');
        $taxa = $bairro !== '' ? (new Bairro())->obterValorPorNome($bairro) : 0.0;
        $taxaF = Variacao::formatarValor($taxa);

        $this->text(implode('**', [
            (string) ($cliente['nome'] ?? ''),
            (string) ($cliente['rua'] ?? ''),
            (string) ($cliente['numero'] ?? ''),
            $bairro,
            (string) ($cliente['complemento'] ?? ''),
            (string) $taxa,
            $taxaF,
            (string) ($cliente['id'] ?? ''),
        ]));
    }

    public function adicionarAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $produtoId = (int) $this->request->postString('produto', '0');
        $telefone = trim($this->request->postString('telefone'));
        $nome = trim($this->request->postString('nome'));
        $mesa = trim($this->request->postString('mesa'));
        $quantidade = max(1, (int) $this->request->postString('quantidade', '1'));
        $obs = trim($this->request->postString('obs'));
        $sabores = (int) $this->request->postString('sabores', '0');
        $variacaoParam = trim($this->request->postString('variacao'));
        $totalInformado = (float) str_replace(',', '.', $this->request->postString('total_item', '0'));

        $produto = $produtoId > 0 ? (new Produto())->buscarPorId($produtoId) : null;
        if ($produto === null) {
            $this->text('Produto inválido!');
            return;
        }

        // Calcula o valor autoritativo no servidor (produto/variação + adicionais selecionados)
        $valorBase = (float) ($produto['valor_venda'] ?? 0);
        $variacaoId = 0;
        if ($variacaoParam !== '') {
            $variacaoModel = new Variacao();
            if (ctype_digit($variacaoParam) && (int) $variacaoParam > 0) {
                $variacaoId = (int) $variacaoParam;
                $variacao = $variacaoModel->buscarPorId($variacaoId);
            } else {
                $variacao = $variacaoModel->buscarPorProdutoENome($produtoId, $variacaoParam);
                $variacaoId = $variacao !== null ? (int) ($variacao['id'] ?? 0) : 0;
            }
            if ($variacao !== null) {
                $valorBase = (float) ($variacao['valor'] ?? $valorBase);
            }
        } elseif ($valorBase <= 0 && $totalInformado > 0) {
            $valorBase = $totalInformado / $quantidade;
        }

        $valorAdicionais = (new ItemTemporario())->somarAdicionaisSelecionados($sessao, $produtoId, 0);
        $valorUnitario = ($variacaoParam !== '' || (float) ($produto['valor_venda'] ?? 0) > 0)
            ? ($valorBase + $valorAdicionais)
            : $valorBase;
        $totalItem = round($valorUnitario * $quantidade, 2);

        $clienteId = $telefone !== ''
            ? (new Cliente())->obterOuCriarPorTelefone($telefone, $nome)
            : 0;
        $categoriaId = (int) ($produto['categoria'] ?? 0);
        $carrinhoModel->adicionar(
            $sessao,
            $clienteId,
            $produtoId,
            $quantidade,
            $totalItem,
            $obs,
            $sabores,
            $variacaoId,
            $categoriaId,
            $valorBase,
            $mesa,
            $nome
        );

        $this->text('Inserido com Sucesso');
    }

    public function listarAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $itens = $carrinhoModel->listarItens($sessao);
        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $this->view->render('carrinho/partials/listar-itens', [
            'itens' => $itens,
            'totalCarrinhoFormatado' => Variacao::formatarValor($totalCarrinho),
            'totalItens' => count($itens),
        ]);
    }

    public function mudarQuantidadeAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'mais'));

        $carrinhoModel->alterarQuantidade($sessao, $id, $acao);

        $this->text('Alterado com Sucesso');
    }

    public function excluirAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $id = (int) $this->request->postString('id', '0');
        $carrinhoModel->excluir($sessao, $id);

        $this->text('Excluido com Sucesso');
    }

    public function listarIconeAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $itens = $carrinhoModel->listarItens($sessao);
        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $this->view->render('carrinho/partials/listar-itens-icone', [
            'itens' => $itens,
            'totalCarrinhoFormatado' => Variacao::formatarValor($totalCarrinho),
            'totalItens' => count($itens),
        ]);
    }

    public function editarObsAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $id = (int) $this->request->postString('id', '0');
        $obs = trim($this->request->postString('obs'));

        if ($id <= 0) {
            $this->text('Item inválido!');
            return;
        }

        $carrinhoModel->atualizarObservacao($sessao, $id, $obs);
        $this->text('Salvo com Sucesso');
    }

    public function listarAdicionaisCarrinhoAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $carrinhoId = (int) $this->request->postString('id', '0');
        $idSabor = (int) $this->request->postString('id_sabor', '0');

        $tempModel = new ItemTemporario();
        $adicionais = [];

        if ($idSabor > 0) {
            $pdo = \App\Core\Database::connection();
            $stmt = $pdo->prepare(
                'SELECT id, quantidade FROM carrinho WHERE sessao = :sessao AND pedido = 0 AND id_sabor = :id_sabor ORDER BY id ASC'
            );
            $stmt->execute([':sessao' => $sessao, ':id_sabor' => $idSabor]);
            foreach ($stmt->fetchAll() as $sub) {
                $subId = (int) ($sub['id'] ?? 0);
                $subQtd = max(1, (int) ($sub['quantidade'] ?? 1));
                foreach ($tempModel->listarAdicionaisDoCarrinho($subId, $sessao) as $adc) {
                    $adc['carrinho_id'] = $subId;
                    $adc['valor'] = round(((float) $adc['valor']) * $subQtd, 2);
                    $adc['valor_formatado'] = Variacao::formatarValor($adc['valor']);
                    $adicionais[] = $adc;
                }
            }
        } elseif ($carrinhoId > 0) {
            foreach ($tempModel->listarAdicionaisDoCarrinho($carrinhoId, $sessao) as $adc) {
                $adc['carrinho_id'] = $carrinhoId;
                $adicionais[] = $adc;
            }
        }

        $this->view->render('carrinho/partials/listar-adicionais', [
            'carrinhoId' => $carrinhoId,
            'idSabor' => $idSabor,
            'adicionais' => $adicionais,
        ]);
    }

    public function excluirAdicionalAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $tempId = (int) $this->request->postString('id', '0');
        $carrinhoId = (int) $this->request->postString('carrinho', '0');
        $idSabor = (int) $this->request->postString('id_sabor', '0');

        $carrinhoModel->removerAdicional($sessao, $tempId, $carrinhoId, $idSabor);
        $this->text('Excluido com Sucesso');
    }

    public function finalizar(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterSessao();
        $itens = $carrinhoModel->listarItens($sessao);

        if ($itens === []) {
            $this->redirect('');
            return;
        }

        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $clienteId = (int) ($itens[0]['cliente'] ?? 0);
        $mesaPedido = trim((string) ($itens[0]['mesa'] ?? ''));
        $nomeClientePedido = trim((string) ($itens[0]['nome_cliente'] ?? ''));
        $cliente = $clienteId > 0 ? (new Cliente())->buscarPorId($clienteId) : null;
        $modoBalcao = ((int) Session::get('id', 0)) > 0;
        $esconderDelivery = $modoBalcao || ($clienteId === 0 && $mesaPedido !== '' && $mesaPedido !== '0');
        $mesas = $modoBalcao ? (new Mesa())->listarOrdenadoPorId() : [];

        if ($cliente === null) {
            $cliente = [
                'nome' => $nomeClientePedido,
                'telefone' => '',
                'rua' => '',
                'numero' => '',
                'bairro' => '',
                'complemento' => '',
            ];
        }

        $bairroCliente = (string) ($cliente['bairro'] ?? '');

        $bairroModel = new Bairro();
        $bairros = $bairroModel->listarOrdenadoPorId();
        $taxaEntrega = $bairroModel->obterValorPorNome($bairroCliente);

        $this->render('carrinho/finalizar', [
            'totalCarrinho' => $totalCarrinho,
            'totalCarrinhoFormatado' => Variacao::formatarValor($totalCarrinho),
            'taxaEntrega' => $taxaEntrega,
            'taxaEntregaFormatada' => Variacao::formatarValor($taxaEntrega),
            'cliente' => $cliente,
            'bairros' => $bairros,
            'esconderDelivery' => $esconderDelivery,
            'modoBalcao' => $modoBalcao,
            'mesas' => $mesas,
            'mesaPedido' => $mesaPedido,
        ]);
    }

    public function calcularFreteAjax(): void
    {
        $bairro = trim($this->request->postString('bairro'));
        $entrega = trim($this->request->postString('entrega'));
        $totalCompra = (float) str_replace(',', '.', $this->request->postString('total_compra', '0'));

        $taxaEntrega = $entrega === 'Delivery'
            ? (new Bairro())->obterValorPorNome($bairro)
            : 0.0;

        $finalCompra = $totalCompra + $taxaEntrega;

        $this->text(
            Variacao::formatarValor($taxaEntrega) . '-' . Variacao::formatarValor($finalCompra)
        );
    }

    public function aplicarCupomAjax(): void
    {
        $totalFinal = (float) str_replace(',', '.', trim($this->request->postString('total_final', '0')));
        $codigo = trim($this->request->postString('codigo_cupom'));

        if ($codigo === '') {
            $this->text('0');
            return;
        }

        $valorCupom = (new Cupom())->consumirPorCodigo($codigo);
        if ($valorCupom === null) {
            $this->text('0');
            return;
        }

        $valorTotal = max(0.0, round($totalFinal - $valorCupom, 2));
        $this->text(Variacao::formatarValor($valorTotal) . '**' . $valorCupom);
    }

    public function inserirPedidoAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterSessao();
        $itens = $carrinhoModel->listarItens($sessao);

        if ($itens === []) {
            $this->text('');
            return;
        }

        $pagamento = trim($this->request->postString('pagamento'));
        $entrega = trim($this->request->postString('entrega'));
        $rua = trim($this->request->postString('rua'));
        $numero = trim($this->request->postString('numero'));
        $bairro = trim($this->request->postString('bairro'));
        $complemento = trim($this->request->postString('complemento'));
        $obs = trim($this->request->postString('obs'));
        $trocoRaw = str_replace(',', '.', trim($this->request->postString('troco')));
        $nomeClientePost = trim($this->request->postString('nome_cliente'));
        $telClientePost = trim($this->request->postString('tel_cliente'));
        $mesaPost = trim($this->request->postString('mesa'));
        $cupomValor = max(0.0, (float) str_replace(',', '.', trim($this->request->postString('cupom', '0'))));

        $taxaEntrega = $entrega === 'Delivery'
            ? (new Bairro())->obterValorPorNome($bairro)
            : 0.0;

        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $clienteId = (int) ($itens[0]['cliente'] ?? 0);
        $mesaPedido = $mesaPost !== '' ? $mesaPost : trim((string) ($itens[0]['mesa'] ?? ''));
        $nomeClientePedido = $nomeClientePost !== '' ? $nomeClientePost : trim((string) ($itens[0]['nome_cliente'] ?? ''));

        if ($telClientePost !== '') {
            $clienteModel = new Cliente();
            $clienteId = $clienteModel->obterOuCriarPorTelefone(
                $telClientePost,
                $nomeClientePedido !== '' ? $nomeClientePedido : 'Cliente'
            );
            $clienteModel->atualizarEndereco($clienteId, $rua, $numero, $complemento, $bairro);
        } elseif ($clienteId > 0) {
            (new Cliente())->atualizarEndereco($clienteId, $rua, $numero, $complemento, $bairro);
        }

        $totalComFrete = max(0.0, round($totalCarrinho + $taxaEntrega - $cupomValor, 2));
        $totalPago = $trocoRaw === '' ? $totalComFrete : round((float) $trocoRaw, 2);
        $troco = max(0.0, round($totalPago - $totalComFrete, 2));

        $pedidoId = (new Venda())->criarPedido([
            'cliente' => $clienteId,
            'valor' => $totalComFrete,
            'total_pago' => $totalPago,
            'troco' => $troco,
            'obs' => $obs,
            'taxa_entrega' => $taxaEntrega,
            'tipo_pgto' => $pagamento,
            'entrega' => $entrega,
            'mesa' => $mesaPedido,
            'nome_cliente' => $nomeClientePedido,
            'cupom' => $cupomValor,
        ]);

        $carrinhoModel->vincularAoPedido($sessao, $pedidoId, $clienteId);
        $carrinhoModel->limparSessao();

        $config = (new ConfiguracaoSistema())->obter();
        $previsaoMinutos = max(0, (int) ($config['previsao_entrega'] ?? 50));
        $horaPedido = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
            ->modify("+{$previsaoMinutos} minutes")
            ->format('H:i');

        $this->text($horaPedido);
    }
}
