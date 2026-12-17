<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Adicional;
use App\Models\AdicionalCategoria;
use App\Models\Borda;
use App\Models\Carrinho;
use App\Models\Categoria;
use App\Models\Funcionamento;
use App\Models\Grade;
use App\Models\Guarnicao;
use App\Models\Ingrediente;
use App\Models\ItemTemporario;
use App\Models\Mesa;
use App\Models\Produto;
use App\Models\Variacao;
use App\Models\VariacaoCategoria;

final class ProdutoController extends Controller
{
    public function itens(): void
    {
        [$slug, $sabores] = $this->extrairUrlESabores();
        $categoriaModel = new Categoria();

        $categoria = $slug !== ''
            ? $categoriaModel->buscarPorUrl($slug)
            : $categoriaModel->buscarPrimeiraAtiva();

        if ($categoria === null) {
            $this->redirect('');
            return;
        }

        if ((string) ($categoria['mais_sabores'] ?? 'Não') === 'Sim') {
            $this->redirect('categoria-sabores-' . rawurlencode((string) ($categoria['url'] ?? '')));
            return;
        }

        $sessao = (new Carrinho())->obterSessao();
        if ($sessao !== '') {
            (new ItemTemporario())->limparPendentes($sessao);
        }

        $incluirNaoDelivery = ((int) Session::get('id_ab_mesa', 0)) > 0
            || ((string) Session::get('pedido_balcao', '')) === 'Sim';

        $produtoModel = new Produto();
        $produtos = $produtoModel->listarVitrinePorCategoria((int) $categoria['id'], $incluirNaoDelivery);

        $this->render('produtos/itens', [
            'categoria' => $categoria,
            'categoriaTitulo' => mb_strtoupper((string) ($categoria['nome'] ?? ''), 'UTF-8'),
            'produtos' => $produtos,
            'modoDoisSabores' => false,
            'sabores' => $sabores,
            'nomeMesaSessao' => (string) Session::get('nome_mesa', ''),
            'idAbMesaSessao' => (int) Session::get('id_ab_mesa', 0),
        ]);
    }

    public function pizza(): void
    {
        [$slug] = $this->extrairUrlESabores();
        $categoriaModel = new Categoria();

        $categoria = $slug !== ''
            ? $categoriaModel->buscarPorUrl($slug)
            : $categoriaModel->buscarPrimeiraAtiva();

        if ($categoria === null) {
            $this->redirect('');
            return;
        }

        $sessao = (new Carrinho())->obterOuCriarSessao();
        (new ItemTemporario())->limparPendentes($sessao);

        $categoriaId = (int) $categoria['id'];
        $variacoesCat = (new VariacaoCategoria())->listarPorCategoria($categoriaId, 'ASC');
        $bordas = (new Borda())->listarPorCategoria($categoriaId, true);
        $incluirNaoDelivery = ((int) Session::get('id_ab_mesa', 0)) > 0
            || ((string) Session::get('pedido_balcao', '')) === 'Sim';
        $produtos = (new Produto())->listarVitrinePorCategoria($categoriaId, $incluirNaoDelivery);
        $adicionaisCat = (new AdicionalCategoria())->listarPorCategoria($categoriaId, true);

        foreach ($bordas as &$b) {
            $b['valor_formatado'] = Variacao::formatarValor((float) ($b['valor'] ?? 0));
        }
        unset($b);

        foreach ($adicionaisCat as &$adc) {
            $adc['valor_formatado'] = Variacao::formatarValor((float) ($adc['valor'] ?? 0));
        }
        unset($adc);

        $this->render('produtos/pizza', [
            'categoria' => $categoria,
            'categoriaTitulo' => mb_strtoupper((string) ($categoria['nome'] ?? ''), 'UTF-8'),
            'variacoesCat' => $variacoesCat,
            'bordas' => $bordas,
            'produtos' => $produtos,
            'adicionaisCat' => $adicionaisCat,
            'nomeMesaSessao' => (string) Session::get('nome_mesa', ''),
            'idAbMesaSessao' => (int) Session::get('id_ab_mesa', 0),
        ]);
    }

    public function buscarVariacoesCategoriaAjax(): void
    {
        $id = (int) $this->request->postString('id', '0');
        $varCat = (new VariacaoCategoria())->buscarPorId($id);
        $sabores = $varCat !== null ? (int) ($varCat['sabores'] ?? 0) : 0;
        $this->text((string) $sabores);
    }

    public function itensDoisSabores(): void
    {
        [$slug, $sabores] = $this->extrairUrlESabores();
        if ($sabores !== 2) {
            $sabores = 1;
        }

        $categoriaModel = new Categoria();
        $categoria = $slug !== ''
            ? $categoriaModel->buscarPorUrl($slug)
            : $categoriaModel->buscarPrimeiraAtiva();

        if ($categoria === null) {
            $this->redirect('');
            return;
        }

        if ((string) ($categoria['mais_sabores'] ?? 'Não') === 'Sim') {
            $this->redirect('categoria-sabores-' . rawurlencode((string) ($categoria['url'] ?? '')));
            return;
        }

        $sessao = (new Carrinho())->obterSessao();
        if ($sessao !== '') {
            (new ItemTemporario())->limparPendentes($sessao);
        }

        $incluirNaoDelivery = ((int) Session::get('id_ab_mesa', 0)) > 0
            || ((string) Session::get('pedido_balcao', '')) === 'Sim';

        $produtoModel = new Produto();
        $produtos = $produtoModel->listarVitrinePorCategoria((int) $categoria['id'], $incluirNaoDelivery);

        $this->render('produtos/itens', [
            'categoria' => $categoria,
            'categoriaTitulo' => mb_strtoupper((string) ($categoria['nome'] ?? ''), 'UTF-8'),
            'produtos' => $produtos,
            'modoDoisSabores' => true,
            'sabores' => $sabores,
        ]);
    }

    public function variacoes(): void
    {
        [$slug, $sabores] = $this->extrairUrlESabores();
        $produtoModel = new Produto();

        $produto = $slug !== ''
            ? $produtoModel->buscarPorUrl($slug)
            : $produtoModel->buscarPrimeiroAtivo();

        if ($produto === null) {
            $this->redirect('');
            return;
        }

        $produtoId = (int) $produto['id'];
        $variacaoModel = new Variacao();
        $variacoes = $variacaoModel->listarAtivasPorProduto($produtoId);
        $temAdicionaisOuIngredientes = count((new Adicional())->listarAtivosPorProduto($produtoId)) > 0
            || count((new Ingrediente())->listarAtivosPorProduto($produtoId)) > 0
            || count((new Guarnicao())->listarAtivasPorProduto($produtoId)) > 0;

        $this->render('produtos/variacoes', [
            'produto' => $produto,
            'produtoTitulo' => mb_strtoupper((string) ($produto['nome'] ?? ''), 'UTF-8'),
            'urlCategoria' => (string) ($produto['url_categoria'] ?? ''),
            'variacoes' => $variacoes,
            'temAdicionaisOuIngredientes' => $temAdicionaisOuIngredientes,
            'sabores' => $sabores,
            'textoSabor' => $this->textoSabor($sabores),
        ]);
    }

    public function adicionais(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();

        [$produto, $itemVariacao, $urlCompletaLink, $valorBase, $sabores] = $this->resolverProdutoEVariacao();
        if ($produto === null) {
            $this->redirect('');
            return;
        }

        $produtoId = (int) ($produto['id'] ?? 0);
        $grades = (new Grade())->listarAtivasComItensPorProduto($produtoId);
        if ($grades !== []) {
            (new ItemTemporario())->limparPendentes($sessao);
            $temVariacaoGrade = false;
            foreach ($grades as $g) {
                if ((string) ($g['tipo_item'] ?? '') === 'Variação') {
                    $temVariacaoGrade = true;
                    break;
                }
            }

            $valorVenda = (float) ($produto['valor_venda'] ?? 0);
            $this->render('produtos/adicionais-grades', [
                'produto' => $produto,
                'urlCategoria' => (string) ($produto['url_categoria'] ?? ''),
                'grades' => $grades,
                'temVariacaoGrade' => $temVariacaoGrade,
                'valorProduto' => $valorVenda,
                'valorProdutoFormatado' => Variacao::formatarValor($valorVenda),
                'nomeMesaSessao' => (string) Session::get('nome_mesa', ''),
                'idAbMesaSessao' => (int) Session::get('id_ab_mesa', 0),
            ]);
            return;
        }

        $this->render('produtos/adicionais', [
            'produto' => $produto,
            'itemVariacao' => $itemVariacao,
            'urlCompletaLink' => $urlCompletaLink,
            'valorItem' => $valorBase,
            'sabores' => $sabores,
            'textoSabor' => $this->textoSabor($sabores),
        ]);
    }

    public function listarAdicionaisAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $produtoId = (int) $this->request->postString('id', '0');
        $valorItem = (float) str_replace(',', '.', $this->request->postString('valor', '0'));

        $adicionais = $produtoId > 0
            ? (new Adicional())->listarAtivosPorProduto($produtoId)
            : [];

        $selecionados = (new ItemTemporario())->listarIdsSelecionados($sessao, 'adicionais', 0);

        $valorTotal = $valorItem;
        foreach ($adicionais as &$adc) {
            $adcId = (int) $adc['id'];
            $marcado = isset($selecionados[$adcId]);

            if ($marcado) {
                $adc['icone'] = 'bi-check-square-fill';
                $adc['titulo_link'] = 'Remover Adicional';
                $adc['acao'] = 'Não';
                $valorTotal += (float) ($adc['valor'] ?? 0);
            } else {
                $adc['icone'] = 'bi-square';
                $adc['titulo_link'] = 'Escolher Adicional';
                $adc['acao'] = 'Sim';
            }
        }
        unset($adc);

        $this->view->render('produtos/partials/listar-adicionais', [
            'adicionais' => $adicionais,
            'valorTotalFormatado' => Variacao::formatarValor($valorTotal),
        ]);
    }

    public function alternarAdicionalAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $id = (int) $this->request->postString('id', '0');
        $quantidadePost = $this->request->post('quantidade');

        if ($quantidadePost !== null && trim((string) $quantidadePost) !== '') {
            $quantidade = max(0, (int) $quantidadePost);
            (new ItemTemporario())->definirQuantidadeAdicionalCategoria($sessao, $id, $quantidade);
            $this->text('Alterado com Sucesso');
            return;
        }

        $acao = trim($this->request->postString('acao', 'Sim'));
        $cat = trim($this->request->postString('cat', ''));

        (new ItemTemporario())->alternarAdicional($sessao, $id, $acao, $cat);

        $this->text('Alterado com Sucesso');
    }

    public function listarIngredientesAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $produtoId = (int) $this->request->postString('id', '0');

        $ingredientes = $produtoId > 0
            ? (new Ingrediente())->listarAtivosPorProduto($produtoId)
            : [];

        $removidos = (new ItemTemporario())->listarIdsSelecionados($sessao, 'ingredientes', 0);

        foreach ($ingredientes as &$ing) {
            $ingId = (int) $ing['id'];
            $estaRemovido = isset($removidos[$ingId]);

            if (!$estaRemovido) {
                $ing['icone'] = 'bi-check-square-fill';
                $ing['titulo_link'] = 'Remover Ingrediente';
                $ing['acao'] = 'Não';
            } else {
                $ing['icone'] = 'bi-square';
                $ing['titulo_link'] = 'Adicionar Ingrediente';
                $ing['acao'] = 'Sim';
            }
        }
        unset($ing);

        $this->view->render('produtos/partials/listar-ingredientes', [
            'ingredientes' => $ingredientes,
        ]);
    }

    public function alternarIngredienteAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Não'));

        (new ItemTemporario())->alternarIngrediente($sessao, $id, $acao);

        $this->text('Alterado com Sucesso');
    }

    public function listarGuarnicoesAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $produtoId = (int) $this->request->postString('id', '0');

        $produto = $produtoId > 0 ? (new Produto())->buscarPorId($produtoId) : null;
        $limiteGuarnicoes = (int) ($produto['guarnicoes'] ?? 0);
        $guarnicoes = $produtoId > 0
            ? (new Guarnicao())->listarAtivasPorProduto($produtoId)
            : [];

        $selecionadas = (new ItemTemporario())->listarIdsSelecionados($sessao, 'guarnicoes', 0);

        foreach ($guarnicoes as &$g) {
            $gId = (int) $g['id'];
            if (isset($selecionadas[$gId])) {
                $g['icone'] = 'bi-check-square-fill';
                $g['titulo_link'] = 'Remover Guarnição';
                $g['acao'] = 'Não';
            } else {
                $g['icone'] = 'bi-square';
                $g['titulo_link'] = 'Adicionar Guarnição';
                $g['acao'] = 'Sim';
            }
        }
        unset($g);

        $this->view->render('produtos/partials/listar-guarnicoes', [
            'guarnicoes' => $guarnicoes,
            'limiteGuarnicoes' => $limiteGuarnicoes,
        ]);
    }

    public function alternarGuarnicaoAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        $mensagem = (new ItemTemporario())->alternarGuarnicao($sessao, $id, $acao);
        $this->text($mensagem);
    }

    public function adicionarItemGradeAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $id = (int) $this->request->postString('id', '0');
        $grade = (int) $this->request->postString('grade', '0');
        $valor = (float) str_replace(',', '.', $this->request->postString('valor', '0'));
        $tipo = trim($this->request->postString('tipo', ''));
        $quantidadeRaw = trim($this->request->postString('quantidade', ''));
        $quantidade = $quantidadeRaw === '' ? 1 : (int) $quantidadeRaw;
        $tipagem = trim($this->request->postString('tipagem', ''));

        (new ItemTemporario())->salvarItemGrade($sessao, $id, $grade, $valor, $tipo, $quantidade, $tipagem);
        $this->text('Alterado com Sucesso');
    }

    public function listarItensGradeAjax(): void
    {
        $sessao = (new Carrinho())->obterOuCriarSessao();
        $produtoId = (int) $this->request->postString('id', '0');

        $resumo = (new ItemTemporario())->calcularTotalGrade($sessao, $produtoId);
        $this->text($resumo['total'] . '*' . $resumo['total_formatado'] . '*' . $resumo['valor_produto']);
    }

    public function observacoes(): void
    {
        $idAbMesa = (int) Session::get('id_ab_mesa', 0);
        $nomeMesaSessao = (string) Session::get('nome_mesa', '');
        $pedidoBalcaoSessao = ((string) Session::get('pedido_balcao', '')) === 'Sim';
        $situacao = (new Funcionamento())->situacao();
        if (!$situacao['aberto'] && $idAbMesa <= 0 && !$pedidoBalcaoSessao) {
            $mensagemJs = json_encode($situacao['mensagem'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $urlHomeJs = json_encode($this->request->url(''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            echo "<script>window.alert({$mensagemJs}); window.location={$urlHomeJs};</script>";
            return;
        }

        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        [$produto, $itemVariacao, $urlCompletaLink, $valorBase, $sabores, $variacaoId] = $this->resolverProdutoEVariacao();
        if ($produto === null) {
            $this->redirect('');
            return;
        }

        $produtoId = (int) $produto['id'];
        $totalAdicionais = (new ItemTemporario())->somarAdicionaisSelecionados($sessao, $produtoId, 0);
        $valorItem = $valorBase + $totalAdicionais;
        $temAdicionaisOuIngredientes = count((new Adicional())->listarAtivosPorProduto($produtoId)) > 0
            || count((new Ingrediente())->listarAtivosPorProduto($produtoId)) > 0
            || count((new Guarnicao())->listarAtivasPorProduto($produtoId)) > 0;

        $clienteSessao = $carrinhoModel->buscarClienteDaSessao($sessao);
        $dadosSessaoCarrinho = $carrinhoModel->buscarDadosMesaENomeDaSessao($sessao);
        $usuarioPainelId = (int) Session::get('id', 0);
        $mesas = $usuarioPainelId > 0 ? (new Mesa())->listarOrdenadoPorId() : [];
        $urlCategoria = (string) ($produto['url_categoria'] ?? '');
        $urlSegundoSabor = $urlCategoria !== ''
            ? $this->request->url('2sabores-' . rawurlencode($urlCategoria) . '?sabores=2')
            : $this->request->url('');

        $nomeClienteResolvido = (string) ($clienteSessao['nome'] ?? $dadosSessaoCarrinho['nome_cliente'] ?? '');

        $this->render('produtos/observacoes', [
            'produto' => $produto,
            'produtoTitulo' => mb_strtoupper((string) ($produto['nome'] ?? ''), 'UTF-8'),
            'itemVariacao' => $itemVariacao,
            'variacaoId' => $variacaoId,
            'urlCompletaLink' => $urlCompletaLink,
            'valorItem' => $valorItem,
            'valorItemFormatado' => Variacao::formatarValor($valorItem),
            'nomeCliente' => $nomeClienteResolvido,
            'telefoneCliente' => (string) ($clienteSessao['telefone'] ?? ''),
            'modoBalcao' => $usuarioPainelId > 0,
            'mesas' => $mesas,
            'mesaCarrinho' => (string) ($dadosSessaoCarrinho['mesa'] ?? ''),
            'temAdicionaisOuIngredientes' => $temAdicionaisOuIngredientes,
            'sabores' => $sabores,
            'textoSabor' => $this->textoSabor($sabores),
            'urlSegundoSabor' => $urlSegundoSabor,
            'nomeMesaSessao' => $nomeMesaSessao,
            'idAbMesaSessao' => $idAbMesa,
        ]);
    }

    /**
     * Resolve o produto, a variação opcional e o indicador de sabores.
     *
     * @return array{0: array<string, mixed>|null, 1: string, 2: string, 3: float, 4: int, 5: int}
     */
    private function resolverProdutoEVariacao(): array
    {
        [$urlCompleta, $sabores] = $this->extrairUrlESabores();
        $partes = $urlCompleta !== '' ? explode('_', $urlCompleta, 2) : [''];
        $slug = trim($partes[0] ?? '');
        $itemVariacao = trim($partes[1] ?? '');

        $produtoModel = new Produto();
        $produto = $slug !== ''
            ? $produtoModel->buscarPorUrl($slug)
            : $produtoModel->buscarPrimeiroAtivo();

        if ($produto === null) {
            return [null, '', '', 0.0, $sabores, 0];
        }

        $produtoId = (int) $produto['id'];
        $produtoUrl = (string) ($produto['url'] ?? '');
        $valorBase = (float) ($produto['valor_venda'] ?? 0);
        $variacaoId = 0;

        if ($itemVariacao !== '') {
            $variacao = (new Variacao())->buscarPorProdutoENome($produtoId, $itemVariacao);
            if ($variacao !== null) {
                $valorBase = (float) ($variacao['valor'] ?? $valorBase);
                $variacaoId = (int) ($variacao['id'] ?? 0);
            }
        }

        $urlCompletaLink = rawurlencode($produtoUrl)
            . ($itemVariacao !== '' ? '_' . rawurlencode($itemVariacao) : '');

        return [$produto, $itemVariacao, $urlCompletaLink, $valorBase, $sabores, $variacaoId];
    }

    /**
     * Extrai `url` e `sabores` tanto via query string (?sabores=1) quanto via formato legado (&sabores=1).
     *
     * @return array{0: string, 1: int}
     */
    private function extrairUrlESabores(): array
    {
        $urlRaw = trim($this->request->routeOrQuery('url'));
        $sabores = (int) $this->request->queryString('sabores', '0');

        if (str_contains($urlRaw, '&sabores=')) {
            [$urlRaw, $saboresParte] = explode('&sabores=', $urlRaw, 2);
            if ($sabores === 0) {
                $sabores = (int) $saboresParte;
            }
        }

        if ($sabores !== 1 && $sabores !== 2) {
            $sabores = 0;
        }

        return [trim($urlRaw), $sabores];
    }

    private function textoSabor(int $sabores): string
    {
        if ($sabores === 1) {
            return ' (1º Sabor)';
        }

        if ($sabores === 2) {
            return ' (2º Sabor)';
        }

        return '';
    }
}
