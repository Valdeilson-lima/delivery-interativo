<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Core\Slug;
use App\Models\Adicional;
use App\Models\Categoria;
use App\Models\EstoqueMovimentacao;
use App\Models\Grade;
use App\Models\Guarnicao;
use App\Models\Ingrediente;
use App\Models\Produto;
use App\Models\Variacao;
use App\Models\VariacaoCategoria;
use RuntimeException;
use Throwable;

final class ProdutoController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirPermissao(['produtos', 'estoque']) === null) {
            return;
        }

        $categoriaFiltro = (int) $this->request->postString('p1', '0');
        $produtos = (new Produto())->listarAdmin($categoriaFiltro);

        foreach ($produtos as &$p) {
            $p['nome_resumido'] = mb_strimwidth((string) ($p['nome'] ?? ''), 0, 25, '...');
            $p['valor_compra_formatado'] = $this->formatarMoeda((float) ($p['valor_compra'] ?? 0));
            $p['valor_venda_formatado'] = $this->formatarMoeda((float) ($p['valor_venda'] ?? 0));
            $p['val_promocional_formatado'] = $this->formatarMoeda((float) ($p['val_promocional'] ?? 0));
            $temEst = (string) ($p['tem_estoque'] ?? 'Não');
            $est = (int) ($p['estoque'] ?? 0);
            $nivEst = (int) ($p['nivel_estoque'] ?? 0);
            $p['alerta_estoque'] = ($nivEst >= $est && $temEst === 'Sim') ? 'text-danger' : '';
            if ($temEst === 'Sim' && $est <= 0) {
                $p['row_bg'] = 'background:#ffdddd;';
            } elseif ($temEst === 'Sim' && $est <= $nivEst) {
                $p['row_bg'] = 'background:#fff8dd;';
            } elseif ($temEst === 'Sim' && $est > $nivEst) {
                $p['row_bg'] = 'background:#ddffe1;';
            } else {
                $p['row_bg'] = '';
            }
        }
        unset($p);

        $this->view->render('sistema/painel/paginas/produtos/listar', [
            'produtos' => $produtos,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $categoria = (int) $this->request->postString('categoria', '0');
        $valorCompra = $this->parseDecimal($this->request->postString('valor_compra', '0'));
        $valorVenda = $this->parseDecimal($this->request->postString('valor_venda', '0'));
        $descricao = trim($this->request->postString('descricao'));
        $nivelEstoque = (int) $this->request->postString('nivel_estoque', '0');
        $temEstoque = trim($this->request->postString('tem_estoque', 'Não'));
        $guarnicoes = (int) $this->request->postString('guarnicoes', '0');
        $promocao = trim($this->request->postString('promocao', 'Não'));
        $valPromocional = $this->parseDecimal($this->request->postString('val_promocional', '0'));
        $combo = trim($this->request->postString('combo', 'Não'));
        $delivery = trim($this->request->postString('delivery', 'Sim'));
        $preparado = trim($this->request->postString('preparado', 'Sim'));

        if ($nome === '') {
            $this->text('Informe o nome do produto!');
            return;
        }

        if ($categoria <= 0 || (new Categoria())->buscarPorId($categoria) === null) {
            $this->text('Cadastre uma Categoria de Produtos para o Produto');
            return;
        }

        if ($valorCompra < 0 || $valorVenda < 0 || $valPromocional < 0 || $nivelEstoque < 0 || $guarnicoes < 0) {
            $this->text('Valores numéricos não podem ser negativos!');
            return;
        }

        if ($promocao === 'Sim' && $valPromocional <= 0) {
            $this->text('Você precisa adicionar um valor Promocional ou desativar o campo Promoção!');
            return;
        }

        $model = new Produto();

        if ($model->nomeEmUso($nome, $id)) {
            $this->text('Produto já Cadastrado, escolha outro nome!!');
            return;
        }

        $existente = $id > 0 ? $model->buscarPorId($id) : null;
        $fotoAtual = (string) ($existente['foto'] ?? 'sem-foto.jpg');
        $pastaProdutos = $this->pastaImagensPainel('produtos');

        $upload = $this->processarUploadImagem(
            $this->request->file('foto'),
            $pastaProdutos,
            ['png', 'jpg', 'jpeg', 'gif', 'webp'],
            $fotoAtual,
            'sem-foto.jpg',
            false
        );

        if ($upload['erro'] !== null) {
            $this->text($upload['erro']);
            return;
        }

        $novoArquivo = $upload['arquivo'];
        $trocouFoto = $novoArquivo !== $fotoAtual;

        try {
            $model->salvar($id, [
                'nome' => $nome,
                'categoria' => $categoria,
                'valor_compra' => $valorCompra,
                'valor_venda' => $valorVenda,
                'val_promocional' => $valPromocional,
                'descricao' => $descricao,
                'foto' => $novoArquivo,
                'nivel_estoque' => $nivelEstoque,
                'tem_estoque' => $temEstoque === 'Sim' ? 'Sim' : 'Não',
                'guarnicoes' => $guarnicoes,
                'promocao' => $promocao === 'Sim' ? 'Sim' : 'Não',
                'combo' => $combo === 'Sim' ? 'Sim' : 'Não',
                'delivery' => $delivery === 'Não' ? 'Não' : 'Sim',
                'preparado' => $preparado === 'Não' ? 'Não' : 'Sim',
                'url' => Slug::gerar($nome),
            ]);
        } catch (Throwable $e) {
            if ($trocouFoto) {
                $this->removerArquivoSeExistir($pastaProdutos, $novoArquivo, 'sem-foto.jpg');
            }
            throw $e;
        }

        if ($trocouFoto) {
            $this->removerArquivoSeExistir($pastaProdutos, $fotoAtual, 'sem-foto.jpg');
        }

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new Produto();
            $existente = $model->buscarPorId($id);
            $model->excluir($id);
            if ($existente !== null) {
                $this->removerArquivoSeExistir(
                    $this->pastaImagensPainel('produtos'),
                    (string) ($existente['foto'] ?? ''),
                    'sem-foto.jpg'
                );
            }
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatus(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Produto())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    public function entrada(): void
    {
        $usuario = $this->exigirPermissao(['produtos', 'estoque', 'entradas']);
        if ($usuario === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $quantidade = (int) $this->request->postString('quantidade_entrada', '0');
        $motivo = trim($this->request->postString('motivo_entrada'));

        if ($produtoId <= 0 || $quantidade <= 0) {
            $this->text('Informe uma quantidade válida!');
            return;
        }

        try {
            (new EstoqueMovimentacao())->registrarEntrada($produtoId, $quantidade, $motivo, (int) $usuario['id']);
        } catch (RuntimeException $e) {
            $this->text($e->getMessage());
            return;
        }

        $this->text('Salvo com Sucesso');
    }

    public function saida(): void
    {
        $usuario = $this->exigirPermissao(['produtos', 'estoque', 'saidas']);
        if ($usuario === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $quantidade = (int) $this->request->postString('quantidade_saida', '0');
        $motivo = trim($this->request->postString('motivo_saida'));

        if ($produtoId <= 0 || $quantidade <= 0) {
            $this->text('Informe uma quantidade válida!');
            return;
        }

        try {
            (new EstoqueMovimentacao())->registrarSaida($produtoId, $quantidade, $motivo, (int) $usuario['id']);
        } catch (RuntimeException $e) {
            $this->text($e->getMessage());
            return;
        }

        $this->text('Salvo com Sucesso');
    }

    // ==================== VARIAÇÕES ====================

    public function listarVariacoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $prodRow = $produtoId > 0 ? (new Produto())->buscarPorId($produtoId) : null;
        $catId = (int) ($prodRow['categoria'] ?? 0);
        $varCats = $catId > 0 ? (new VariacaoCategoria())->listarPorCategoria($catId, 'ASC') : [];
        $mapaSiglaCat = [];
        foreach ($varCats as $vc) {
            $mapaSiglaCat[mb_strtoupper(trim((string) ($vc['sigla'] ?? '')), 'UTF-8')] = (int) ($vc['id'] ?? 0);
        }

        $variacoes = (new Variacao())->listarAdminPorProduto($produtoId);

        foreach ($variacoes as &$v) {
            $v['valor_formatado'] = $this->formatarMoeda((float) ($v['valor'] ?? 0));
            $siglaKey = mb_strtoupper(trim((string) ($v['sigla'] ?? '')), 'UTF-8');
            $v['id_variacao_cat'] = $mapaSiglaCat[$siglaKey] ?? 0;
        }
        unset($v);

        $this->view->render('sistema/painel/paginas/produtos/listar-variacoes', [
            'variacoes' => $variacoes,
        ]);
    }

    public function listarVariacoesCategoria(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $categoriaId = (int) $this->request->postString('id', '0');
        $variacoesCat = (new VariacaoCategoria())->listarPorCategoria($categoriaId, 'ASC');

        $html = '<select class="form-control" id="variacao" name="variacao" style="width:100%;" required>';
        if ($variacoesCat !== []) {
            foreach ($variacoesCat as $vc) {
                $idVc = (int) ($vc['id'] ?? 0);
                $siglaVc = htmlspecialchars((string) ($vc['sigla'] ?? ''), ENT_QUOTES, 'UTF-8');
                $nomeVc = htmlspecialchars((string) ($vc['nome'] ?? ''), ENT_QUOTES, 'UTF-8');
                $html .= '<option value="' . $idVc . '">' . $siglaVc . ' - ' . $nomeVc . '</option>';
            }
        } else {
            $html .= '<option value="">Cadastre uma Variação na Categoria</option>';
        }
        $html .= '</select>';

        $this->html($html);
    }

    public function inserirVariacoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $idEditar = (int) $this->request->postString('id_item', '0');
        $variacaoCatId = (int) $this->request->postString('variacao', '0');
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));

        if ($produtoId <= 0) {
            $this->text('Produto inválido!');
            return;
        }

        if ($valor < 0) {
            $this->text('O valor da variação não pode ser negativo!');
            return;
        }

        if ($variacaoCatId > 0) {
            $varCat = (new VariacaoCategoria())->buscarPorId($variacaoCatId);
            if ($varCat === null) {
                $this->text('Variação da categoria não encontrada!');
                return;
            }
            $sigla = mb_substr(str_replace(' ', '', trim((string) ($varCat['sigla'] ?? ''))), 0, 15);
            $nome = trim((string) ($varCat['nome'] ?? ''));
            $descricao = trim((string) ($varCat['descricao'] ?? ''));
        } else {
            $sigla = mb_substr(str_replace(' ', '', trim($this->request->postString('sigla'))), 0, 15);
            $nome = trim($this->request->postString('nome'));
            $descricao = trim($this->request->postString('descricao'));
        }

        if ($sigla === '') {
            $this->text('Informe a sigla da variação!');
            return;
        }

        $model = new Variacao();
        if ($model->siglaEmUso($produtoId, $sigla, $idEditar)) {
            $this->text('Valor Já Cadastrado para essa variação');
            return;
        }

        if ($idEditar <= 0) {
            $model->inserir($produtoId, $sigla, $nome, $valor, $descricao);
        } else {
            $model->atualizar($idEditar, $produtoId, $sigla, $nome, $valor, $descricao);
        }

        $this->text('Salvo com Sucesso');
    }

    public function excluirVariacoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Variacao())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusVariacoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Variacao())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    // ==================== INGREDIENTES ====================

    public function listarIngredientes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $ingredientes = (new Ingrediente())->listarAdminPorProduto($produtoId);

        $this->view->render('sistema/painel/paginas/produtos/listar-ingredientes', [
            'ingredientes' => $ingredientes,
        ]);
    }

    public function inserirIngredientes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));

        if ($produtoId <= 0 || $nome === '') {
            $this->text('Digite o Nome do Ingrediente!');
            return;
        }

        $model = new Ingrediente();
        if ($model->nomeEmUso($produtoId, $nome)) {
            $this->text('Ingrediente já Cadastrado, escolha outra!!');
            return;
        }

        $model->inserir($produtoId, $nome);

        $this->text('Salvo com Sucesso');
    }

    public function excluirIngredientes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Ingrediente())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusIngredientes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Ingrediente())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    // ==================== ADICIONAIS ====================

    public function listarAdicionais(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $adicionais = (new Adicional())->listarAdminPorProduto($produtoId);

        foreach ($adicionais as &$a) {
            $a['valor_formatado'] = $this->formatarMoeda((float) ($a['valor'] ?? 0));
        }
        unset($a);

        $this->view->render('sistema/painel/paginas/produtos/listar-adicionais', [
            'adicionais' => $adicionais,
        ]);
    }

    public function inserirAdicionais(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));

        if ($produtoId <= 0 || $nome === '') {
            $this->text('Digite o Nome do Adicional!');
            return;
        }

        if ($valor < 0) {
            $this->text('O valor do adicional não pode ser negativo!');
            return;
        }

        $model = new Adicional();
        if ($model->nomeEmUso($produtoId, $nome)) {
            $this->text('Adicional já Cadastrado, escolha outro!!');
            return;
        }

        $model->inserir($produtoId, $nome, $valor);

        $this->text('Salvo com Sucesso');
    }

    public function excluirAdicionais(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Adicional())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusAdicionais(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Adicional())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    // ==================== GUARNIÇÕES (Módulo 10) ====================

    public function listarGuarnicoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $guarnicoes = (new Guarnicao())->listarAdminPorProduto($produtoId);

        $this->view->render('sistema/painel/paginas/produtos/listar-guarnicoes', [
            'guarnicoes' => $guarnicoes,
        ]);
    }

    public function inserirGuarnicoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));

        if ($produtoId <= 0 || $nome === '') {
            $this->text('Digite o Nome da Guarnição!');
            return;
        }

        $model = new Guarnicao();
        if ($model->nomeEmUso($produtoId, $nome)) {
            $this->text('Guarnição já Cadastrada, escolha outra!!');
            return;
        }

        $model->inserir($produtoId, $nome);
        $this->text('Salvo com Sucesso');
    }

    public function excluirGuarnicoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Guarnicao())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusGuarnicoes(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Guarnicao())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    // ==================== GRADES E ITENS DE GRADE (Módulo 14) ====================

    public function listarGrades(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $grades = (new Grade())->listarPorProduto($produtoId);

        $this->view->render('sistema/painel/paginas/produtos/listar-grades', [
            'grades' => $grades,
        ]);
    }

    public function inserirGrades(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $produtoId = (int) $this->request->postString('id', '0');
        $idGradeEditar = (int) $this->request->postString('id_grade_editar', '0');
        $texto = trim($this->request->postString('texto'));
        $tipoItem = trim($this->request->postString('tipo_item', 'Múltiplo'));
        $valorItem = trim($this->request->postString('valor_item', 'Agregado'));
        $limite = max(0, (int) $this->request->postString('limite', '0'));
        $nomeComprovante = trim($this->request->postString('nome_comprovante'));
        $adicional = trim($this->request->postString('adicional', 'Não'));

        if (($idGradeEditar <= 0 && $produtoId <= 0) || $texto === '') {
            $this->text('Preencha o texto da grade!');
            return;
        }

        $model = new Grade();
        if ($idGradeEditar > 0) {
            $model->atualizarGrade($idGradeEditar, $tipoItem, $valorItem, $texto, $limite, $nomeComprovante, $adicional);
        } else {
            $model->criarGrade($produtoId, $tipoItem, $valorItem, $texto, $limite, $nomeComprovante, $adicional);
        }
        $this->text('Salvo com Sucesso');
    }

    public function excluirGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Grade())->excluirGrade($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Grade())->alterarStatusGrade($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    public function listarItensGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $gradeId = (int) $this->request->postString('id', '0');
        $itens = (new Grade())->listarItensPorGrade($gradeId);

        foreach ($itens as &$it) {
            $it['valor_formatado'] = $this->formatarMoeda((float) ($it['valor'] ?? 0));
        }
        unset($it);

        $this->view->render('sistema/painel/paginas/produtos/listar-itens', [
            'itens' => $itens,
        ]);
    }

    public function inserirItensGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $gradeId = (int) $this->request->postString('id', '0');
        $idItemEditar = (int) $this->request->postString('id_item_editar', '0');
        $texto = trim($this->request->postString('texto'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));
        $limite = max(0, (int) $this->request->postString('limite', '0'));
        $adicionalId = (int) $this->request->postString('adicional', '0');
        $eAdicional = trim($this->request->postString('e_adicional', 'Não'));

        if ($valor < 0) {
            $this->text('O valor do item não pode ser negativo!');
            return;
        }

        if ($eAdicional === 'Sim' && $adicionalId <= 0) {
            $this->text('Selecione um adicional!');
            return;
        }

        if ($eAdicional !== 'Sim' && $texto === '') {
            $this->text('Digite o Texto do Item!');
            return;
        }

        if ($eAdicional === 'Sim') {
            $adcRow = (new Adicional())->buscarPorId($adicionalId);
            if ($adcRow === null) {
                $this->text('Adicional não encontrado!');
                return;
            }
            $texto = trim((string) ($adcRow['nome'] ?? $texto));
        } else {
            $adicionalId = 0;
        }

        $model = new Grade();
        if ($idItemEditar > 0) {
            $model->atualizarItem($idItemEditar, $texto, $valor, $limite, $adicionalId);
        } else {
            $gradeRow = $gradeId > 0 ? $model->buscarPorId($gradeId) : null;
            if ($gradeRow === null) {
                $this->text('Grade inválida!');
                return;
            }
            $produtoIdAutoritativo = (int) ($gradeRow['produto'] ?? 0);
            $model->criarItem($produtoIdAutoritativo, $gradeId, $texto, $valor, $limite, $adicionalId);
        }
        $this->text('Salvo com Sucesso');
    }

    public function listarValorAdicional(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $adicionalId = (int) $this->request->postString('adicional', '0');
        $adc = (new Adicional())->buscarPorId($adicionalId);
        $this->text($adc !== null ? (string) ($adc['valor'] ?? '') : '');
    }

    public function excluirItemGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Grade())->excluirItem($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatusItemGrade(): void
    {
        if ($this->exigirPermissao('produtos') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Grade())->alterarStatusItem($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }
}
