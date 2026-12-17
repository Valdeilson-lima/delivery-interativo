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
use App\Services\MercadoPagoPixService;
use App\Services\WhatsAppService;
use DateTimeImmutable;
use DateTimeZone;

final class CarrinhoController extends Controller
{
    public function index(): void
    {
        (new Carrinho())->obterOuCriarSessao();

        $this->render('carrinho/index', [
            'nomeMesaSessao' => (string) Session::get('nome_mesa', ''),
            'idAbMesaSessao' => (int) Session::get('id_ab_mesa', 0),
        ]);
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
            $this->text('*******0**0,00******');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $usaDistancia = ((string) ($config['entrega_distancia'] ?? 'Não')) === 'Sim'
            && trim((string) ($config['chave_api_maps'] ?? '')) !== '';

        $bairro = (string) ($cliente['bairro'] ?? '');
        $taxa = (!$usaDistancia && $bairro !== '') ? (new Bairro())->obterValorPorNome($bairro) : 0.0;
        $taxaF = !$usaDistancia ? Variacao::formatarValor($taxa) : '';

        $this->text(implode('**', [
            (string) ($cliente['nome'] ?? ''),
            (string) ($cliente['rua'] ?? ''),
            (string) ($cliente['numero'] ?? ''),
            $bairro,
            (string) ($cliente['complemento'] ?? ''),
            $usaDistancia ? '' : (string) $taxa,
            $taxaF,
            (string) ($cliente['id'] ?? ''),
            (string) ($cliente['cep'] ?? ''),
            (string) ($cliente['cidade'] ?? ''),
        ]));
    }

    public function adicionarAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $produtoId = (int) $this->request->postString('produto', '0');
        $telefone = trim($this->request->postString('telefone'));
        $nome = trim($this->request->postString('nome'));
        $mesaPost = trim($this->request->postString('mesa'));
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);
        $mesa = $mesaPost !== '' ? $mesaPost : ($idAbMesa > 0 ? (string) $idAbMesa : '');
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

        $temEstoque = (string) ($produto['tem_estoque'] ?? 'Não');
        $estoqueAtual = (int) ($produto['estoque'] ?? 0);
        if ($temEstoque === 'Sim' && $quantidade > $estoqueAtual) {
            $this->text('Quantidade em Estoque insuficiente, possui apenas ' . $estoqueAtual . ' Itens');
            return;
        }

        $preparado = (string) ($produto['preparado'] ?? 'Sim');
        $statusMesaItem = ($preparado === 'Sim' && $mesa !== '' && $mesa !== '0') ? 'Aguardando' : '';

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

        $tempModel = new ItemTemporario();
        $temGradesAtivas = (new \App\Models\Grade())->produtoTemGradesAtivas($produtoId);
        if ($temGradesAtivas) {
            $resumoGrade = $tempModel->calcularTotalGrade($sessao, $produtoId);
            $valorBase = (float) ($resumoGrade['valor_produto'] ?? $valorBase);
            $valorUnitario = (float) ($resumoGrade['total'] ?? 0);
            if ($valorUnitario <= 0 && $totalInformado > 0) {
                $valorUnitario = $totalInformado;
            }
        } else {
            $valorAdicionais = $tempModel->somarAdicionaisSelecionados($sessao, $produtoId, 0);
            $valorUnitario = ($variacaoParam !== '' || (float) ($produto['valor_venda'] ?? 0) > 0)
                ? ($valorBase + $valorAdicionais)
                : $valorBase;
        }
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
            $nome,
            $statusMesaItem
        );

        $this->text('Inserido com Sucesso');
    }

    public function adicionarPizzaAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        $variacaoCatId = (int) $this->request->postString('variacao', '0');
        $idsRaw = trim($this->request->postString('ids', ''));
        $obs = trim($this->request->postString('obs', ''));
        $bordaId = (int) $this->request->postString('borda', '0');
        $mesaPost = trim($this->request->postString('mesa', ''));
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);
        $mesa = $mesaPost !== '' ? $mesaPost : ($idAbMesa > 0 ? (string) $idAbMesa : '0');

        $ids = [];
        foreach (explode('-', $idsRaw) as $parte) {
            $pid = (int) trim($parte);
            if ($pid > 0) {
                $ids[] = $pid;
            }
        }

        if ($variacaoCatId <= 0 || $ids === []) {
            $this->text('Selecione o tamanho e pelo menos um sabor!');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $regraMaisSabores = (string) ($config['mais_sabores'] ?? 'Média');

        $carrinhoId = $carrinhoModel->adicionarPizza($sessao, $variacaoCatId, $ids, $obs, $bordaId, $regraMaisSabores, $mesa);
        if ($carrinhoId <= 0) {
            $this->text('Não foi possível adicionar o item ao carrinho.');
            return;
        }

        $this->text('Inserido com Sucesso');
    }

    public function listarAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);

        $itens = $carrinhoModel->listarItens($sessao, $idAbMesa > 0 ? $idAbMesa : null);
        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $this->view->render('carrinho/partials/listar-itens', [
            'itens' => $itens,
            'totalCarrinhoFormatado' => Variacao::formatarValor($totalCarrinho),
            'totalItens' => count($itens),
            'ocultarExcluir' => $idAbMesa > 0,
        ]);
    }

    public function mudarQuantidadeAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'mais'));

        $mensagem = $carrinhoModel->alterarQuantidade($sessao, $id, $acao, $idAbMesa > 0 ? $idAbMesa : null);

        $this->text($mensagem);
    }

    public function excluirAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);

        $id = (int) $this->request->postString('id', '0');
        if ($idAbMesa > 0) {
            $carrinhoModel->excluirPorId($id);
        } else {
            $carrinhoModel->excluir($sessao, $id);
        }

        $this->text('Excluido com Sucesso');
    }

    public function listarIconeAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);

        $itens = $carrinhoModel->listarItens($sessao, $idAbMesa > 0 ? $idAbMesa : null);
        $totalCarrinho = 0.0;
        foreach ($itens as $item) {
            $totalCarrinho += (float) ($item['total_item'] ?? 0);
        }

        $this->view->render('carrinho/partials/listar-itens-icone', [
            'itens' => $itens,
            'totalCarrinhoFormatado' => Variacao::formatarValor($totalCarrinho),
            'totalItens' => count($itens),
            'ocultarExcluir' => $idAbMesa > 0,
        ]);
    }

    public function editarObsAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);

        $id = (int) $this->request->postString('id', '0');
        $obs = trim($this->request->postString('obs'));

        if ($id <= 0) {
            $this->text('Item inválido!');
            return;
        }

        $carrinhoModel->atualizarObservacao($sessao, $id, $obs, $idAbMesa > 0 ? $idAbMesa : null);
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
            'pedidoBalcaoSessao' => ((string) Session::get('pedido_balcao', '')) === 'Sim',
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

    public function gerarPixAjax(): void
    {
        $config = (new ConfiguracaoSistema())->obter();
        $chavePix = trim((string) ($config['chave_pix'] ?? ''));
        $tipoChave = trim((string) ($config['tipo_chave'] ?? ''));

        if ($chavePix !== '') {
            $tipoEsc = htmlspecialchars($tipoChave, ENT_QUOTES, 'UTF-8');
            $chaveEsc = htmlspecialchars($chavePix, ENT_QUOTES, 'UTF-8');
            echo '<b>Chave Pix</b><br>';
            echo '<b>' . $tipoEsc . '</b> : ' . $chaveEsc;
            return;
        }

        $valor = (float) str_replace(',', '.', trim($this->request->postString('valor', '0')));
        $pixService = new MercadoPagoPixService();
        $res = $pixService->gerarPix($valor);

        if (!$res['ok']) {
            $this->text((string) ($res['message'] ?? 'Configure o Token da Api Pix no arquivo ApiConfig'));
            return;
        }

        $qrBase64 = htmlspecialchars((string) ($res['qr_code_base64'] ?? ''), ENT_QUOTES, 'UTF-8');
        $codigoPix = htmlspecialchars((string) ($res['qr_code'] ?? ''), ENT_QUOTES, 'UTF-8');
        $idRef = htmlspecialchars((string) ($res['id_ref'] ?? ''), ENT_QUOTES, 'UTF-8');

        echo "<img style='display:block;' width='200px' id='base64image' src='data:image/jpeg;base64, {$qrBase64}'/>";
        echo ' <a style="margin-left:15px" class="link-neutro" href="#" onClick="copiar()"><i class="bi bi-clipboard text-primary"></i> <span><small><small>Copiar Chave Pix <br><input type="text" id="chave_pix_copia" value="' . $codigoPix . '" style="background: transparent; border:none; width:100px; opacity:0" readonly></small></small></span> </a>';
        echo '<input type="hidden" id="codigo_pix" value="' . $idRef . '">';
    }

    public function aplicarCupomAjax(): void
    {
        $totalFinal = (float) str_replace(',', '.', trim($this->request->postString('total_final', '0')));
        $codigo = trim($this->request->postString('codigo_cupom'));

        if ($codigo === '') {
            $this->text('0');
            return;
        }

        $resultado = (new Cupom())->aplicarPorCodigo($codigo, $totalFinal);
        $status = (string) ($resultado['status'] ?? 'invalido');

        if ($status === 'invalido') {
            $this->text('0');
            return;
        }
        if ($status === 'vencido') {
            $this->text('1');
            return;
        }
        if ($status === 'esgotado') {
            $this->text('2');
            return;
        }
        if ($status === 'valor_minimo') {
            $minimo = (float) ($resultado['valor_minimo'] ?? 0);
            $this->text('3**' . number_format($minimo, 2, ',', '.'));
            return;
        }

        $valorCupom = (float) ($resultado['valor'] ?? 0);
        $valorTotal = max(0.0, round($totalFinal - $valorCupom, 2));
        $this->text(
            Variacao::formatarValor($valorTotal) . '**' . $valorCupom . '**' . Variacao::formatarValor($valorCupom)
        );
    }

    public function inserirPedidoAjax(): void
    {
        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterSessao();
        $itens = $carrinhoModel->listarItens($sessao);

        if ($itens === []) {
            $this->text('0');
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
        $codigoPix = trim($this->request->postString('codigo_pix'));
        $cep = trim($this->request->postString('cep'));
        $cidade = trim($this->request->postString('cidade'));
        $taxaInformadaRaw = str_replace(',', '.', trim($this->request->postString('taxa_entrega', '')));

        $config = (new ConfiguracaoSistema())->obter();
        $pixService = new MercadoPagoPixService();
        $pago = 'Não';
        if ($codigoPix !== '') {
            $statusApi = $pixService->verificarStatus($codigoPix);
            if ($statusApi === 'approved') {
                $pago = 'Sim';
            }
        }

        if ($pagamento === 'Pix' && $pago === 'Não' && trim((string) ($config['chave_pix'] ?? '')) === '' && $pixService->possuiToken()) {
            $this->text('Pagamento nao realizado!!');
            return;
        }

        $usaDistancia = ((string) ($config['entrega_distancia'] ?? 'Não')) === 'Sim'
            && trim((string) ($config['chave_api_maps'] ?? '')) !== '';

        if ($entrega !== 'Delivery') {
            $taxaEntrega = 0.0;
        } elseif ($usaDistancia && $taxaInformadaRaw !== '') {
            $taxaEntrega = max(0.0, round((float) $taxaInformadaRaw, 2));
        } else {
            $taxaEntrega = (new Bairro())->obterValorPorNome($bairro);
        }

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
            $clienteModel->atualizarEndereco($clienteId, $rua, $numero, $complemento, $bairro, $cep, $cidade);
        } elseif ($clienteId > 0) {
            (new Cliente())->atualizarEndereco($clienteId, $rua, $numero, $complemento, $bairro, $cep, $cidade);
        }

        $totalComFrete = max(0.0, round($totalCarrinho + $taxaEntrega - $cupomValor, 2));
        $totalPago = $trocoRaw === '' ? $totalComFrete : round((float) $trocoRaw, 2);
        $troco = max(0.0, round($totalPago - $totalComFrete, 2));

        $vendaModel = new Venda();
        $numeroPedido = $vendaModel->proximoNumeroPedidoHoje();
        $pedidoId = $vendaModel->criarPedido([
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
            'pago' => $pago,
            'ref_api' => $codigoPix,
            'pedido' => $numeroPedido,
        ]);

        $carrinhoModel->vincularAoPedido($sessao, $pedidoId, $clienteId);
        $carrinhoModel->limparSessao();

        $previsaoMinutos = max(0, (int) ($config['previsao_entrega'] ?? 50));
        $horaPedido = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
            ->modify("+{$previsaoMinutos} minutes")
            ->format('H:i');

        if ((string) ($config['status_whatsapp'] ?? '') === 'Api' && $telClientePost !== '') {
            $telWhats = WhatsAppService::formatarTelefoneWhats($telClientePost);
            $totalComFreteF = Variacao::formatarValor($totalComFrete);
            $mensagem = '*Pedido:* ' . $numeroPedido . '%0A';
            $mensagem .= '*Cliente:* ' . $nomeClientePedido . '%0A';
            $mensagem .= '*Telefone:* ' . $telClientePost . '%0A';
            $mensagem .= '*Valor:* R$ ' . $totalComFreteF . '%0A';
            $mensagem .= '*Pagamento:* ' . $pagamento . '%0A';
            $mensagem .= '*Pago:* ' . $pago . '%0A';
            $mensagem .= '*Previsão Entrega:* ' . $horaPedido . '%0A';
            $mensagem .= '%0A________________________________%0A%0A';
            $mensagem .= '*_Detalhes do Pedido_* %0A %0A';

            $itensPedido = $carrinhoModel->listarItensPorPedido($pedidoId);
            foreach ($itensPedido as $it) {
                $sigla = trim((string) ($it['sigla_variacao'] ?? ''));
                $siglaStr = $sigla !== '' ? $sigla : '';
                $mensagem .= '%0A✅' . (int) ($it['quantidade'] ?? 1) . ' - ' . (string) ($it['nome_produto'] ?? '') . ' ' . $siglaStr . '%0A';
                if (!empty($it['nome_borda'])) {
                    $mensagem .= '   _Borda: ' . (string) $it['nome_borda'] . '_%0A';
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
                        $prefixoQtd = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
                        $itensTxt[] = $prefixoQtd . (string) ($gi['texto'] ?? '');
                    }
                    if ($itensTxt !== []) {
                        $mensagem .= '   *' . (string) ($gr['nome_comprovante'] ?? '') . ':* ' . implode(', ', $itensTxt) . '%0A';
                    }
                }
                if (!empty($it['obs'])) {
                    $mensagem .= ' ```Observações: ' . (string) $it['obs'] . '```%0A';
                }
            }

            if ($obs !== '') {
                $mensagem .= '%0A*Observações do Pedido*%0A_' . $obs . '_%0A%0A';
            }
            if ($entrega === 'Delivery') {
                $mensagem .= '%0A*Endereço do Cliente*%0A_' . trim("{$rua} {$numero} {$complemento} {$bairro}") . '_';
            }
            $mensagem .= '%0A%0A```Obrigado pela preferência```%0A';

            (new WhatsAppService())->enviarTexto(
                (string) ($config['instancia'] ?? ''),
                (string) ($config['token'] ?? ''),
                $telWhats,
                $mensagem,
                (string) ($config['seletor_api'] ?? 'menuia')
            );
        }

        $this->text($horaPedido . '*Pedido Finalizado*' . $pedidoId);
    }

    public function listarGradesCarrinhoAjax(): void
    {
        $carrinhoId = (int) $this->request->postString('id', '0');
        $produtoId = (int) $this->request->postString('produto', '0');

        $grades = (new ItemTemporario())->listarGradesDoCarrinho($carrinhoId, $produtoId);
        $this->view->render('carrinho/partials/listar-grades', [
            'grades' => $grades,
        ]);
    }

    public function acompanharPedido(): void
    {
        $id = (int) $this->request->routeOrQuery('id', '0');
        $pedido = $id > 0 ? (new Venda())->buscarPorIdComCliente($id) : null;
        if ($pedido === null) {
            $this->redirect('');
            return;
        }

        $config = (new ConfiguracaoSistema())->obter();
        $itens = (new Carrinho())->listarItensPorPedido($id);
        $valor = (float) ($pedido['valor'] ?? 0);
        $taxaEntrega = (float) ($pedido['taxa_entrega'] ?? 0);
        $cupom = (float) ($pedido['cupom'] ?? 0);
        $valorDosItens = max(0.0, $valor - $taxaEntrega + $cupom);
        $previsao = max(0, (int) ($config['previsao_entrega'] ?? 50));
        $horaTs = strtotime((string) ($pedido['hora'] ?? 'now'));
        $horaPrevisao = $horaTs !== false
            ? date('H:i', strtotime("+{$previsao} minutes", $horaTs))
            : substr((string) ($pedido['hora'] ?? '00:00'), 0, 5);

        $this->render('pedidos/acompanhar', [
            'pedido' => $pedido,
            'itens' => $itens,
            'numeroPedido' => (int) ($pedido['pedido'] ?? 0) > 0 ? (int) $pedido['pedido'] : $id,
            'valorFormatado' => Variacao::formatarValor($valor),
            'taxaEntregaFormatada' => Variacao::formatarValor($taxaEntrega),
            'cupomFormatado' => Variacao::formatarValor($cupom),
            'valorDosItensFormatado' => Variacao::formatarValor($valorDosItens),
            'horaPrevisao' => $horaPrevisao,
            'possuiTokenPix' => (new MercadoPagoPixService())->possuiToken(),
        ]);
    }

    public function listarStatusPedidoAjax(): void
    {
        $id = (int) $this->request->postString('id', '0');
        $pedido = $id > 0 ? (new Venda())->buscarPorIdComCliente($id) : null;
        $status = (string) ($pedido['status'] ?? 'Iniciado');

        $ordem = [
            'Iniciado' => 1,
            'Aceito' => 2,
            'Preparando' => 3,
            'Entrega' => 4,
            'Finalizado' => 5,
        ];
        $nivelAtual = $ordem[$status] ?? 1;

        $etapas = [
            ['nivel' => 1, 'label' => 'Pedido Enviado'],
            ['nivel' => 2, 'label' => 'Pedido Aceito'],
            ['nivel' => 3, 'label' => 'Pedido em Produção'],
            ['nivel' => 4, 'label' => 'Em Rota de Entrega'],
            ['nivel' => 5, 'label' => 'Entregue'],
        ];

        $this->view->render('pedidos/partials/listar-status', [
            'etapas' => $etapas,
            'nivelAtual' => $nivelAtual,
        ]);
    }
}
