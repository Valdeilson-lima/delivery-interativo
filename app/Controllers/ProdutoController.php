<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Adicional;
use App\Models\Carrinho;
use App\Models\Categoria;
use App\Models\Funcionamento;
use App\Models\Ingrediente;
use App\Models\ItemTemporario;
use App\Models\Produto;
use App\Models\Variacao;

final class ProdutoController extends Controller
{
    public function itens(): void
    {
        $slug = $this->request->routeOrQuery('url');
        $categoriaModel = new Categoria();

        $categoria = $slug !== ''
            ? $categoriaModel->buscarPorUrl($slug)
            : $categoriaModel->buscarPrimeiraAtiva();

        if ($categoria === null) {
            $this->redirect('');
            return;
        }

        $produtoModel = new Produto();
        $produtos = $produtoModel->listarVitrinePorCategoria((int) $categoria['id']);

        $this->render('produtos/itens', [
            'categoria' => $categoria,
            'categoriaTitulo' => mb_strtoupper((string) ($categoria['nome'] ?? ''), 'UTF-8'),
            'produtos' => $produtos,
        ]);
    }

    public function variacoes(): void
    {
        $slug = $this->request->routeOrQuery('url');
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
            || count((new Ingrediente())->listarAtivosPorProduto($produtoId)) > 0;

        $this->render('produtos/variacoes', [
            'produto' => $produto,
            'produtoTitulo' => mb_strtoupper((string) ($produto['nome'] ?? ''), 'UTF-8'),
            'urlCategoria' => (string) ($produto['url_categoria'] ?? ''),
            'variacoes' => $variacoes,
            'temAdicionaisOuIngredientes' => $temAdicionaisOuIngredientes,
        ]);
    }

    public function adicionais(): void
    {
        (new Carrinho())->obterOuCriarSessao();

        [$produto, $itemVariacao, $urlCompletaLink, $valorBase] = $this->resolverProdutoEVariacao();
        if ($produto === null) {
            $this->redirect('');
            return;
        }

        $this->render('produtos/adicionais', [
            'produto' => $produto,
            'itemVariacao' => $itemVariacao,
            'urlCompletaLink' => $urlCompletaLink,
            'valorItem' => $valorBase,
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
        $acao = trim($this->request->postString('acao', 'Sim'));

        (new ItemTemporario())->alternarAdicional($sessao, $id, $acao);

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

    public function observacoes(): void
    {
        $situacao = (new Funcionamento())->situacao();
        if (!$situacao['aberto']) {
            $mensagemJs = json_encode($situacao['mensagem'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $urlHomeJs = json_encode($this->request->url(''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            echo "<script>window.alert({$mensagemJs}); window.location={$urlHomeJs};</script>";
            return;
        }

        $carrinhoModel = new Carrinho();
        $sessao = $carrinhoModel->obterOuCriarSessao();

        [$produto, $itemVariacao, $urlCompletaLink, $valorBase] = $this->resolverProdutoEVariacao();
        if ($produto === null) {
            $this->redirect('');
            return;
        }

        $produtoId = (int) $produto['id'];
        $totalAdicionais = (new ItemTemporario())->somarAdicionaisSelecionados($sessao, $produtoId, 0);
        $valorItem = $valorBase + $totalAdicionais;
        $temAdicionaisOuIngredientes = count((new Adicional())->listarAtivosPorProduto($produtoId)) > 0
            || count((new Ingrediente())->listarAtivosPorProduto($produtoId)) > 0;

        $clienteSessao = $carrinhoModel->buscarClienteDaSessao($sessao);

        $this->render('produtos/observacoes', [
            'produto' => $produto,
            'produtoTitulo' => mb_strtoupper((string) ($produto['nome'] ?? ''), 'UTF-8'),
            'itemVariacao' => $itemVariacao,
            'urlCompletaLink' => $urlCompletaLink,
            'valorItem' => $valorItem,
            'valorItemFormatado' => Variacao::formatarValor($valorItem),
            'nomeCliente' => (string) ($clienteSessao['nome'] ?? ''),
            'telefoneCliente' => (string) ($clienteSessao['telefone'] ?? ''),
            'temAdicionaisOuIngredientes' => $temAdicionaisOuIngredientes,
        ]);
    }

    /**
     * Resolve o produto e a variação opcional a partir do parâmetro de rota/query `url`
     * no formato `slug` ou `slug_NomeVariacao`.
     *
     * @return array{0: array<string, mixed>|null, 1: string, 2: string, 3: float}
     */
    private function resolverProdutoEVariacao(): array
    {
        $urlCompleta = trim($this->request->routeOrQuery('url'));
        $partes = $urlCompleta !== '' ? explode('_', $urlCompleta, 2) : [''];
        $slug = trim($partes[0] ?? '');
        $itemVariacao = trim($partes[1] ?? '');

        $produtoModel = new Produto();
        $produto = $slug !== ''
            ? $produtoModel->buscarPorUrl($slug)
            : $produtoModel->buscarPrimeiroAtivo();

        if ($produto === null) {
            return [null, '', '', 0.0];
        }

        $produtoId = (int) $produto['id'];
        $produtoUrl = (string) ($produto['url'] ?? '');
        $valorBase = (float) ($produto['valor_venda'] ?? 0);

        if ($itemVariacao !== '') {
            $variacao = (new Variacao())->buscarPorProdutoENome($produtoId, $itemVariacao);
            if ($variacao !== null) {
                $valorBase = (float) ($variacao['valor'] ?? $valorBase);
            }
        }

        $urlCompletaLink = rawurlencode($produtoUrl)
            . ($itemVariacao !== '' ? '_' . rawurlencode($itemVariacao) : '');

        return [$produto, $itemVariacao, $urlCompletaLink, $valorBase];
    }
}
