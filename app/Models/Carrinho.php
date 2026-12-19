<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Session;
use Throwable;

final class Carrinho
{
    private const SESSION_KEY = 'sessao_usuario';

    public function obterSessao(): string
    {
        $sessao = Session::get(self::SESSION_KEY, '');
        return is_string($sessao) ? trim($sessao) : '';
    }

    public function obterOuCriarSessao(): string
    {
        $sessao = $this->obterSessao();
        if ($sessao !== '') {
            return $sessao;
        }

        $novaSessao = date('Y-m-d-H:i:s-') . random_int(0, 1500);
        Session::set(self::SESSION_KEY, $novaSessao);

        return $novaSessao;
    }

    /**
     * Retorna os itens em aberto (pedido = 0) do carrinho da sessão atual ou de uma abertura de mesa.
     *
     * @return list<array<string, mixed>>
     */
    public function listarItens(?string $sessao = null, ?int $aberturaMesaId = null, ?int $pedidoEdicaoId = null): array
    {
        $pedidoEdicaoAtivo = $pedidoEdicaoId !== null && $pedidoEdicaoId > 0 ? $pedidoEdicaoId : 0;
        $mesaIdAtiva = $aberturaMesaId !== null && $aberturaMesaId > 0 ? $aberturaMesaId : 0;
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($pedidoEdicaoAtivo <= 0 && $mesaIdAtiva <= 0 && $sessaoAtiva === '') {
            return [];
        }

        $pdo = Database::connection();
        if ($pedidoEdicaoAtivo > 0) {
            $stmt = $pdo->prepare(
                "SELECT
                    c.*,
                    COALESCE(c.nome_produto, '') AS nome_produto_tab,
                    COALESCE(p.nome, '') AS nome_produto_ref,
                    COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                    COALESCE(v.sigla, '') AS sigla_variacao_raw,
                    COALESCE(b.nome, '') AS nome_borda_raw
                 FROM carrinho c
                 LEFT JOIN produtos p ON p.id = c.produto
                 LEFT JOIN variacoes v ON v.id = c.variacao
                 LEFT JOIN bordas b ON b.id = c.borda
                 WHERE c.pedido = :pedido AND c.id_sabor = 0
                 ORDER BY c.id ASC"
            );
            $stmt->execute([':pedido' => $pedidoEdicaoAtivo]);
        } elseif ($mesaIdAtiva > 0) {
            $stmt = $pdo->prepare(
                "SELECT
                    c.*,
                    COALESCE(c.nome_produto, '') AS nome_produto_tab,
                    COALESCE(p.nome, '') AS nome_produto_ref,
                    COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                    COALESCE(v.sigla, '') AS sigla_variacao_raw,
                    COALESCE(b.nome, '') AS nome_borda_raw
                 FROM carrinho c
                 LEFT JOIN produtos p ON p.id = c.produto
                 LEFT JOIN variacoes v ON v.id = c.variacao
                 LEFT JOIN bordas b ON b.id = c.borda
                 WHERE c.mesa = :mesa AND c.pedido = 0 AND c.id_sabor = 0
                 ORDER BY c.id ASC"
            );
            $stmt->execute([':mesa' => (string) $mesaIdAtiva]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT
                    c.*,
                    COALESCE(c.nome_produto, '') AS nome_produto_tab,
                    COALESCE(p.nome, '') AS nome_produto_ref,
                    COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                    COALESCE(v.sigla, '') AS sigla_variacao_raw,
                    COALESCE(b.nome, '') AS nome_borda_raw
                 FROM carrinho c
                 LEFT JOIN produtos p ON p.id = c.produto
                 LEFT JOIN variacoes v ON v.id = c.variacao
                 LEFT JOIN bordas b ON b.id = c.borda
                 WHERE c.sessao = :sessao AND c.pedido = 0 AND c.id_sabor = 0
                 ORDER BY c.id ASC"
            );
            $stmt->execute([':sessao' => $sessaoAtiva]);
        }
        $rows = $stmt->fetchAll();

        $tempModel = new ItemTemporario();
        $sessaoFiltro = ($mesaIdAtiva > 0 || $pedidoEdicaoAtivo > 0) ? null : $sessaoAtiva;
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $produtoId = (int) ($row['produto'] ?? 0);
            $itemGrupo = (int) ($row['item'] ?? 0);
            $sabores = (int) ($row['sabores'] ?? 0);
            $bordaId = (int) ($row['borda'] ?? 0);
            $nomeBorda = trim((string) ($row['nome_borda_raw'] ?? ''));
            $quantidade = max(1, (int) ($row['quantidade'] ?? 1));
            $totalItem = (float) ($row['total_item'] ?? 0);
            $valorUnit = $totalItem / $quantidade;
            $siglaRaw = trim((string) ($row['sigla_variacao_raw'] ?? ''));
            if ($siglaRaw === '') {
                $siglaRaw = $tempModel->buscarVariacaoGradeDoCarrinho($id);
            }
            $siglaVariacao = $siglaRaw !== '' ? "({$siglaRaw})" : '';

            $ingredientes = $tempModel->listarIngredientesDoCarrinho($id);
            $adicionais = $tempModel->listarAdicionaisDoCarrinho($id, $sessaoFiltro, $sabores > 0);
            $subItens = [];
            $nomeProdutoTab = trim((string) ($row['nome_produto_tab'] ?? ''));
            $nomeProduto = trim((string) ($row['nome_produto_ref'] ?? ''));
            if ($sabores > 0 && $nomeProdutoTab !== '') {
                $nomeProduto = $nomeProdutoTab;
            } elseif ($nomeProduto === '' && $nomeProdutoTab !== '') {
                $nomeProduto = $nomeProdutoTab;
            }
            $nomeProdutoIcone = $nomeProduto;

            if ($produtoId <= 0 && $itemGrupo > 0) {
                $detalhesSabores = $this->carregarSaboresAgrupados($itemGrupo, $sessaoAtiva, null);
                $subItens = $detalhesSabores['sub_itens'];
                $nomeProduto = $detalhesSabores['nome_combinado'];
                $nomeProdutoIcone = $detalhesSabores['nome_icone'];
                if ($detalhesSabores['foto'] !== '') {
                    $row['foto_produto'] = $detalhesSabores['foto'];
                }
            } elseif ($nomeProduto === '') {
                $nomeProduto = 'Produto';
                $nomeProdutoIcone = 'Produto';
            }

            $temAdicionais = count($adicionais) > 0;
            if (!$temAdicionais && $subItens !== []) {
                foreach ($subItens as $subItem) {
                    if (!empty($subItem['adicionais'])) {
                        $temAdicionais = true;
                        break;
                    }
                }
            }

            $row['nome_produto'] = $nomeProduto;
            $row['nome_produto_icone'] = $nomeProdutoIcone;
            $row['sigla_variacao'] = $siglaVariacao;
            $row['sabores'] = $sabores;
            $row['borda'] = $bordaId;
            $row['nome_borda'] = $nomeBorda;
            $row['sub_itens'] = $subItens;
            $row['quantidade'] = $quantidade;
            $row['total_item'] = $totalItem;
            $row['valor_unit'] = $valorUnit;
            $row['total_item_formatado'] = Variacao::formatarValor($totalItem);
            $row['valor_unit_formatado'] = Variacao::formatarValor($valorUnit);
            $row['ingredientes_removidos'] = $ingredientes;
            $row['guarnicoes'] = $tempModel->listarGuarnicoesDoCarrinho($id);
            $row['grades_selecionadas'] = $tempModel->listarGradesDoCarrinho($id, $produtoId);
            $row['adicionais'] = $adicionais;
            $row['tem_adicionais'] = $temAdicionais;
        }
        unset($row);

        return $rows;
    }

    /**
     * Busca os dados do cliente já associado à sessão atual no carrinho (se houver).
     *
     * @return array<string, mixed>|null
     */
    /**
     * Adiciona uma pizza/item multi-sabores (Módulo 13) ao carrinho,
     * calculando o preço por Média ou Maior Valor + adicionais da categoria + borda.
     *
     * @param list<int> $produtoIds
     */
    public function adicionarPizza(
        string $sessao,
        int $variacaoCatId,
        array $produtoIds,
        string $obs,
        int $bordaId,
        string $regraMaisSabores = 'Média',
        string $mesa = '0',
        int $pedidoEdicaoId = 0
    ): int {
        $idsLimpos = [];
        foreach ($produtoIds as $pid) {
            if ($pid > 0) {
                $idsLimpos[] = $pid;
            }
        }

        if ($sessao === '' || $variacaoCatId <= 0 || $idsLimpos === []) {
            return 0;
        }

        $pdo = Database::connection();
        $variacaoCat = (new VariacaoCategoria())->buscarPorId($variacaoCatId);
        if ($variacaoCat === null) {
            return 0;
        }

        $sigla = trim((string) ($variacaoCat['sigla'] ?? ''));
        $quantidadeSabores = count($idsLimpos);
        $primeiroIdProduto = $idsLimpos[0];
        $categoriaId = (int) ($variacaoCat['categoria'] ?? 0);

        $nomes = [];
        $valores = [];
        $somaValores = 0.0;
        $idVariacaoProduto = 0;

        $stmtProd = $pdo->prepare('SELECT id, nome, categoria, valor_venda FROM produtos WHERE id = :id LIMIT 1');
        $stmtVar = $pdo->prepare(
            'SELECT id, valor FROM variacoes WHERE produto = :produto AND UPPER(sigla) = UPPER(:sigla) LIMIT 1'
        );

        foreach ($idsLimpos as $idx => $prodId) {
            $stmtProd->execute([':id' => $prodId]);
            $prod = $stmtProd->fetch();
            if (!is_array($prod)) {
                continue;
            }

            $nomeP = trim((string) ($prod['nome'] ?? ''));
            if ($categoriaId <= 0) {
                $categoriaId = (int) ($prod['categoria'] ?? 0);
            }

            if ($idx > 0) {
                $nomeP = trim(str_ireplace(['Pizza ', 'Pizza', ' de '], ['', '', ' '], $nomeP));
            }
            if ($nomeP !== '') {
                $nomes[] = $nomeP;
            }

            $stmtVar->execute([
                ':produto' => $prodId,
                ':sigla' => $sigla,
            ]);
            $varRow = $stmtVar->fetch();
            if (is_array($varRow)) {
                $valorP = (float) ($varRow['valor'] ?? 0);
                $idVariacaoProduto = (int) ($varRow['id'] ?? 0);
            } else {
                $valorP = (float) ($prod['valor_venda'] ?? 0);
            }

            $somaValores += $valorP;
            $valores[] = $valorP;
        }

        if ($valores === []) {
            return 0;
        }

        $nomeProdutoFinal = mb_substr(implode(' / ', $nomes), 0, 100);
        if ($regraMaisSabores === 'Média') {
            $valorFinal = $somaValores / count($valores);
        } else {
            $valorFinal = max($valores);
        }

        $tempModel = new ItemTemporario();
        $valorFinal += $tempModel->somarAdicionaisCategoriaSelecionados($sessao, 0);

        if ($bordaId > 0) {
            $borda = (new Borda())->buscarPorId($bordaId);
            if ($borda !== null) {
                $valorFinal += (float) ($borda['valor'] ?? 0);
            }
        }

        $pdo->beginTransaction();
        try {
            $mesaVal = trim($mesa) !== '' ? mb_substr(trim($mesa), 0, 25) : '0';
            $statusMesa = ($mesaVal !== '' && $mesaVal !== '0') ? 'Aguardando' : '';
            $stmt = $pdo->prepare(
                "INSERT INTO carrinho (
                    sessao, cliente, produto, quantidade, total_item, obs, pedido,
                    data, id_sabor, categoria, item, variacao, mesa, nome_cliente,
                    nome_produto, sabores, borda, status, hora
                 ) VALUES (
                    :sessao, 0, :produto, 1, :total_item, :obs, :pedido,
                    CURRENT_DATE, 0, :categoria, 0, :variacao, :mesa, '',
                    :nome_produto, :sabores, :borda, :status, CURRENT_TIME
                 )
                 RETURNING id"
            );
            $stmt->execute([
                ':sessao' => $sessao,
                ':produto' => $primeiroIdProduto,
                ':total_item' => round($valorFinal, 2),
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':pedido' => max(0, $pedidoEdicaoId),
                ':categoria' => $categoriaId,
                ':variacao' => $idVariacaoProduto,
                ':mesa' => $mesaVal,
                ':nome_produto' => $nomeProdutoFinal,
                ':sabores' => $quantidadeSabores,
                ':borda' => max(0, $bordaId),
                ':status' => $statusMesa,
            ]);

            $carrinhoId = (int) $stmt->fetchColumn();
            $tempModel->vincularAdicionaisCategoriaAoCarrinho($sessao, $carrinhoId);

            if ($pedidoEdicaoId > 0) {
                (new Venda())->ajustarValor($pedidoEdicaoId, round($valorFinal, 2));
            }

            $pdo->commit();
            return $carrinhoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function buscarClienteDaSessao(?string $sessao = null): ?array
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT cliente FROM carrinho WHERE sessao = :sessao AND pedido = 0 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);
        $clienteId = (int) $stmt->fetchColumn();

        if ($clienteId <= 0) {
            return null;
        }

        return (new Cliente())->buscarPorId($clienteId);
    }

    /**
     * @return array{mesa: string, nome_cliente: string}
     */
    public function buscarDadosMesaENomeDaSessao(?string $sessao = null): array
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return ['mesa' => '', 'nome_cliente' => ''];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT mesa, nome_cliente FROM carrinho WHERE sessao = :sessao AND pedido = 0 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);
        $row = $stmt->fetch();

        return [
            'mesa' => is_array($row) ? trim((string) ($row['mesa'] ?? '')) : '',
            'nome_cliente' => is_array($row) ? trim((string) ($row['nome_cliente'] ?? '')) : '',
        ];
    }

    public function adicionar(
        string $sessao,
        int $clienteId,
        int $produtoId,
        int $quantidade,
        float $totalItem,
        string $obs,
        int $sabores = 0,
        int $variacaoId = 0,
        int $categoriaId = 0,
        float $valorProdutoAtual = 0.0,
        string $mesa = '',
        string $nomeCliente = '',
        string $status = '',
        int $pedidoEdicaoId = 0
    ): int {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $idSabor = 0;
            $ultProduto = 0;
            $ultVariacao = 0;
            $ultTotalItem = 0.0;

            if ($sabores === 1 || $sabores === 2) {
                $stmtUlt = $pdo->prepare(
                    'SELECT id_sabor, produto, variacao, total_item
                     FROM carrinho
                     WHERE sessao = :sessao AND pedido = 0 AND id_sabor <> 0
                     ORDER BY id DESC
                     LIMIT 1'
                );
                $stmtUlt->execute([':sessao' => $sessao]);
                $ult = $stmtUlt->fetch();
                if (is_array($ult)) {
                    $idSabor = (int) ($ult['id_sabor'] ?? 0);
                    $ultProduto = (int) ($ult['produto'] ?? 0);
                    $ultVariacao = (int) ($ult['variacao'] ?? 0);
                    $ultTotalItem = (float) ($ult['total_item'] ?? 0);
                }

                if ($sabores === 1) {
                    $idSabor += 1;
                }
            }

            $stmt = $pdo->prepare(
                'INSERT INTO carrinho (
                    sessao, cliente, produto, quantidade, total_item, obs, pedido,
                    data, id_sabor, categoria, item, variacao, mesa, nome_cliente, valor_unitario, status, hora
                 ) VALUES (
                    :sessao, :cliente, :produto, :quantidade, :total_item, :obs, :pedido,
                    CURRENT_DATE, :id_sabor, 0, 0, :variacao, :mesa, :nome_cliente, :valor_unitario, :status, CURRENT_TIME
                 )
                 RETURNING id'
            );
            $stmt->execute([
                ':sessao' => $sessao,
                ':cliente' => $clienteId,
                ':produto' => $produtoId,
                ':quantidade' => max(1, $quantidade),
                ':total_item' => round($totalItem, 2),
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':pedido' => max(0, $pedidoEdicaoId),
                ':id_sabor' => $idSabor,
                ':variacao' => $variacaoId,
                ':mesa' => mb_substr(trim($mesa), 0, 25),
                ':nome_cliente' => mb_substr(trim($nomeCliente), 0, 50),
                ':valor_unitario' => round($valorProdutoAtual > 0 ? $valorProdutoAtual : ($totalItem / max(1, $quantidade)), 2),
                ':status' => mb_substr(trim($status), 0, 25),
            ]);

            $carrinhoId = (int) $stmt->fetchColumn();

            (new ItemTemporario())->vincularAoCarrinho($sessao, $produtoId, $carrinhoId);

            if ($pedidoEdicaoId > 0) {
                (new Venda())->ajustarValor($pedidoEdicaoId, round($totalItem, 2));
            }

            // Abate estoque do produto quando possui controle de estoque (Módulo 9)
            $stmtEst = $pdo->prepare("UPDATE produtos SET estoque = GREATEST(0, estoque - :qtd) WHERE id = :id AND tem_estoque = 'Sim'");
            $stmtEst->execute([
                ':qtd' => max(1, $quantidade),
                ':id' => $produtoId,
            ]);

            if ($sabores === 2 && $idSabor > 0) {
                $valorUltProduto = 0.0;
                if ($ultProduto > 0) {
                    $pUlt = (new Produto())->buscarPorId($ultProduto);
                    $valorUltProduto = (float) ($pUlt['valor_venda'] ?? 0);
                }
                if ($ultVariacao > 0) {
                    $stmtVar = $pdo->prepare('SELECT valor FROM variacoes WHERE id = :id LIMIT 1');
                    $stmtVar->execute([':id' => $ultVariacao]);
                    $vUlt = $stmtVar->fetchColumn();
                    if ($vUlt !== false) {
                        $valorUltProduto = (float) $vUlt;
                    }
                }

                $produtoMenor = min($valorProdutoAtual, $valorUltProduto);
                $totalItemCombinado = max(0.0, round($ultTotalItem + $totalItem - $produtoMenor, 2));

                $stmtComb = $pdo->prepare(
                    'INSERT INTO carrinho (
                        sessao, cliente, produto, quantidade, total_item, obs, pedido,
                        data, id_sabor, categoria, item, variacao, mesa, nome_cliente
                     ) VALUES (
                        :sessao, :cliente, 0, 1, :total_item, \'\', 0,
                        CURRENT_DATE, 0, :categoria, :item, :variacao, :mesa, :nome_cliente
                     )'
                );
                $stmtComb->execute([
                    ':sessao' => $sessao,
                    ':cliente' => $clienteId,
                    ':total_item' => $totalItemCombinado,
                    ':categoria' => $categoriaId,
                    ':item' => $idSabor,
                    ':variacao' => $variacaoId,
                    ':mesa' => mb_substr(trim($mesa), 0, 25),
                    ':nome_cliente' => mb_substr(trim($nomeCliente), 0, 50),
                ]);
            }

            $pdo->commit();

            return $carrinhoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function alterarQuantidade(
        string $sessao,
        int $id,
        string $acao,
        ?int $aberturaMesaId = null,
        ?int $pedidoEdicaoId = null
    ): string {
        $pedidoEdicaoAtivo = $pedidoEdicaoId !== null && $pedidoEdicaoId > 0 ? $pedidoEdicaoId : 0;
        $mesaIdAtiva = $aberturaMesaId !== null && $aberturaMesaId > 0 ? $aberturaMesaId : 0;
        if (($pedidoEdicaoAtivo <= 0 && $mesaIdAtiva <= 0 && $sessao === '') || $id <= 0) {
            return 'Item inválido!';
        }

        $pdo = Database::connection();
        if ($pedidoEdicaoAtivo > 0) {
            $stmt = $pdo->prepare(
                'SELECT id, produto, quantidade, total_item FROM carrinho WHERE id = :id AND pedido = :pedido LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':pedido' => $pedidoEdicaoAtivo]);
        } elseif ($mesaIdAtiva > 0) {
            $stmt = $pdo->prepare(
                'SELECT id, produto, quantidade, total_item FROM carrinho WHERE id = :id AND mesa = :mesa AND pedido = 0 LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':mesa' => (string) $mesaIdAtiva]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, produto, quantidade, total_item FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0 LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':sessao' => $sessao]);
        }
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return 'Item não encontrado!';
        }

        $produtoId = (int) ($row['produto'] ?? 0);
        $qtdAtual = max(1, (int) $row['quantidade']);
        $totalAtual = (float) $row['total_item'];
        $valorUnit = $totalAtual / $qtdAtual;

        if ($acao === 'menos' && $qtdAtual <= 1) {
            if ($pedidoEdicaoAtivo > 0) {
                $this->excluir($sessao, $id, $pedidoEdicaoAtivo);
            } elseif ($mesaIdAtiva > 0) {
                $this->excluirPorId($id);
            } else {
                $this->excluir($sessao, $id);
            }
            return 'Alterado com Sucesso';
        }

        // Valida e ajusta estoque do produto (Módulo 16)
        if ($produtoId > 0) {
            $prod = (new Produto())->buscarPorId($produtoId);
            if ($prod !== null && (string) ($prod['tem_estoque'] ?? 'Não') === 'Sim') {
                $estoqueAtual = (int) ($prod['estoque'] ?? 0);
                if ($acao !== 'menos' && $estoqueAtual <= 0) {
                    return 'Quantidade em Estoque insuficiente, possui apenas ' . $estoqueAtual . ' Itens';
                }
                $novoEstoque = $acao === 'menos' ? $estoqueAtual + 1 : max(0, $estoqueAtual - 1);
                $pdo->prepare('UPDATE produtos SET estoque = :estoque WHERE id = :id')->execute([
                    ':estoque' => $novoEstoque,
                    ':id' => $produtoId,
                ]);
            }
        }

        $novaQtd = $acao === 'menos' ? max(1, $qtdAtual - 1) : $qtdAtual + 1;
        $novoTotal = round($novaQtd * $valorUnit, 2);

        $update = $pdo->prepare(
            'UPDATE carrinho SET quantidade = :quantidade, total_item = :total_item WHERE id = :id'
        );
        $update->execute([
            ':quantidade' => $novaQtd,
            ':total_item' => $novoTotal,
            ':id' => $id,
        ]);

        if ($pedidoEdicaoAtivo > 0) {
            $delta = $acao === 'menos' ? -$valorUnit : $valorUnit;
            (new Venda())->ajustarValor($pedidoEdicaoAtivo, $delta);
        }

        return 'Alterado com Sucesso';
    }

    public function excluirPorId(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare('SELECT produto, quantidade FROM carrinho WHERE id = :id LIMIT 1');
            $check->execute([':id' => $id]);
            $row = $check->fetch();

            $pdo->prepare('DELETE FROM carrinho WHERE id = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM temp WHERE carrinho = :id')->execute([':id' => $id]);

            if (is_array($row) && (int) ($row['produto'] ?? 0) > 0) {
                $pdo->prepare("UPDATE produtos SET estoque = estoque + :qtd WHERE id = :id AND tem_estoque = 'Sim'")
                    ->execute([
                        ':qtd' => max(1, (int) ($row['quantidade'] ?? 1)),
                        ':id' => (int) $row['produto'],
                    ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function somarTotalPorMesa(int $aberturaMesaId): float
    {
        if ($aberturaMesaId <= 0) {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(total_item), 0) FROM carrinho WHERE mesa = :mesa AND id_sabor = 0');
        $stmt->execute([':mesa' => (string) $aberturaMesaId]);

        return round((float) $stmt->fetchColumn(), 2);
    }

    /**
     * Lista os itens vinculados a uma abertura de mesa (Módulo 16).
     *
     * @return list<array<string, mixed>>
     */
    public function listarItensPorMesa(int $aberturaMesaId): array
    {
        return $this->listarItens('', $aberturaMesaId);
    }

    public function excluir(string $sessao, int $id, ?int $pedidoEdicaoId = null): void
    {
        $pedidoEdicaoAtivo = $pedidoEdicaoId !== null && $pedidoEdicaoId > 0 ? $pedidoEdicaoId : 0;
        if (($pedidoEdicaoAtivo <= 0 && $sessao === '') || $id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            if ($pedidoEdicaoAtivo > 0) {
                $check = $pdo->prepare('SELECT item, produto, quantidade, total_item FROM carrinho WHERE id = :id AND pedido = :pedido LIMIT 1');
                $check->execute([':id' => $id, ':pedido' => $pedidoEdicaoAtivo]);
            } else {
                $check = $pdo->prepare('SELECT item, produto, quantidade, total_item FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0 LIMIT 1');
                $check->execute([':id' => $id, ':sessao' => $sessao]);
            }
            $rowDel = $check->fetch();
            $itemGrupo = is_array($rowDel) ? (int) ($rowDel['item'] ?? 0) : 0;
            $prodDel = is_array($rowDel) ? (int) ($rowDel['produto'] ?? 0) : 0;
            $qtdDel = is_array($rowDel) ? max(1, (int) ($rowDel['quantidade'] ?? 1)) : 1;
            $totalDel = is_array($rowDel) ? (float) ($rowDel['total_item'] ?? 0) : 0.0;

            if ($pedidoEdicaoAtivo > 0) {
                $stmt = $pdo->prepare('DELETE FROM carrinho WHERE id = :id AND pedido = :pedido');
                $stmt->execute([':id' => $id, ':pedido' => $pedidoEdicaoAtivo]);
                if ($totalDel > 0) {
                    (new Venda())->ajustarValor($pedidoEdicaoAtivo, -$totalDel);
                }
            } else {
                $stmt = $pdo->prepare('DELETE FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0');
                $stmt->execute([
                    ':id' => $id,
                    ':sessao' => $sessao,
                ]);
            }

            if ($prodDel > 0) {
                $stmtDev = $pdo->prepare("UPDATE produtos SET estoque = estoque + :qtd WHERE id = :id AND tem_estoque = 'Sim'");
                $stmtDev->execute([':qtd' => $qtdDel, ':id' => $prodDel]);
            }

            $tempModel = new ItemTemporario();
            if ($pedidoEdicaoAtivo > 0) {
                $pdo->prepare('DELETE FROM temp WHERE carrinho = :id')->execute([':id' => $id]);
            } else {
                $tempModel->excluirPorCarrinho($sessao, $id);
            }

            if ($itemGrupo > 0) {
                $subStmt = $pdo->prepare(
                    'SELECT id, produto, quantidade FROM carrinho WHERE sessao = :sessao AND pedido = 0 AND id_sabor = :item'
                );
                $subStmt->execute([':sessao' => $sessao, ':item' => $itemGrupo]);
                foreach ($subStmt->fetchAll() as $subRow) {
                    $subId = (int) ($subRow['id'] ?? 0);
                    $subProd = (int) ($subRow['produto'] ?? 0);
                    $subQtd = max(1, (int) ($subRow['quantidade'] ?? 1));
                    $tempModel->excluirPorCarrinho($sessao, $subId);
                    if ($subProd > 0) {
                        $stmtDevSub = $pdo->prepare("UPDATE produtos SET estoque = estoque + :qtd WHERE id = :id AND tem_estoque = 'Sim'");
                        $stmtDevSub->execute([':qtd' => $subQtd, ':id' => $subProd]);
                    }
                }
                $delSub = $pdo->prepare(
                    'DELETE FROM carrinho WHERE sessao = :sessao AND pedido = 0 AND id_sabor = :item'
                );
                $delSub->execute([':sessao' => $sessao, ':item' => $itemGrupo]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function atualizarObservacao(
        string $sessao,
        int $id,
        string $obs,
        ?int $aberturaMesaId = null,
        ?int $pedidoEdicaoId = null
    ): bool {
        $pedidoEdicaoAtivo = $pedidoEdicaoId !== null && $pedidoEdicaoId > 0 ? $pedidoEdicaoId : 0;
        $mesaIdAtiva = $aberturaMesaId !== null && $aberturaMesaId > 0 ? $aberturaMesaId : 0;
        if (($pedidoEdicaoAtivo <= 0 && $mesaIdAtiva <= 0 && $sessao === '') || $id <= 0) {
            return false;
        }

        $pdo = Database::connection();
        if ($pedidoEdicaoAtivo > 0) {
            $stmt = $pdo->prepare(
                'UPDATE carrinho SET obs = :obs WHERE id = :id AND pedido = :pedido'
            );
            $stmt->execute([
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':id' => $id,
                ':pedido' => $pedidoEdicaoAtivo,
            ]);
        } elseif ($mesaIdAtiva > 0) {
            $stmt = $pdo->prepare(
                'UPDATE carrinho SET obs = :obs WHERE id = :id AND mesa = :mesa AND pedido = 0'
            );
            $stmt->execute([
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':id' => $id,
                ':mesa' => (string) $mesaIdAtiva,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE carrinho SET obs = :obs WHERE id = :id AND sessao = :sessao AND pedido = 0'
            );
            $stmt->execute([
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':id' => $id,
                ':sessao' => $sessao,
            ]);
        }

        return $stmt->rowCount() > 0;
    }

    public function removerAdicional(string $sessao, int $tempId, int $carrinhoId, int $idSabor = 0): bool
    {
        if ($sessao === '' || $tempId <= 0 || $carrinhoId <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $valorAdicional = (new ItemTemporario())->excluirAdicionalDoCarrinho($sessao, $tempId, $carrinhoId);
            if ($valorAdicional === null) {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare(
                'SELECT total_item, quantidade FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0 LIMIT 1'
            );
            $stmt->execute([
                ':id' => $carrinhoId,
                ':sessao' => $sessao,
            ]);
            $rowCar = $stmt->fetch();
            if (!is_array($rowCar)) {
                $pdo->rollBack();
                return false;
            }

            $qtdItem = max(1, (int) ($rowCar['quantidade'] ?? 1));
            $desconto = round($valorAdicional * $qtdItem, 2);
            $novoTotal = max(0.0, round(((float) $rowCar['total_item']) - $desconto, 2));

            $update = $pdo->prepare(
                'UPDATE carrinho SET total_item = :total_item WHERE id = :id AND sessao = :sessao AND pedido = 0'
            );
            $update->execute([
                ':total_item' => $novoTotal,
                ':id' => $carrinhoId,
                ':sessao' => $sessao,
            ]);

            if ($idSabor > 0) {
                $updGrupo = $pdo->prepare(
                    'UPDATE carrinho SET total_item = GREATEST(0, total_item - :desconto)
                     WHERE sessao = :sessao AND pedido = 0 AND item = :id_sabor'
                );
                $updGrupo->execute([
                    ':desconto' => $desconto,
                    ':sessao' => $sessao,
                    ':id_sabor' => $idSabor,
                ]);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lista os itens de um pedido finalizado (para o comprovante).
     *
     * @return list<array<string, mixed>>
     */
    public function listarItensPorPedido(int $pedidoId): array
    {
        if ($pedidoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                c.*,
                COALESCE(p.nome, '') AS nome_produto,
                COALESCE(c.nome_produto, '') AS nome_produto_tab,
                COALESCE(p.nome, '') AS nome_produto_ref,
                COALESCE(v.sigla, '') AS sigla_variacao_raw,
                COALESCE(b.nome, '') AS nome_borda_raw
             FROM carrinho c
             LEFT JOIN produtos p ON p.id = c.produto
             LEFT JOIN variacoes v ON v.id = c.variacao
             LEFT JOIN bordas b ON b.id = c.borda
             WHERE c.pedido = :pedido AND c.id_sabor = 0
             ORDER BY c.id ASC"
        );
        $stmt->execute([':pedido' => $pedidoId]);
        $rows = $stmt->fetchAll();

        $tempModel = new ItemTemporario();
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $produtoId = (int) ($row['produto'] ?? 0);
            $itemGrupo = (int) ($row['item'] ?? 0);
            $sabores = (int) ($row['sabores'] ?? 0);
            $bordaId = (int) ($row['borda'] ?? 0);
            $nomeBorda = trim((string) ($row['nome_borda_raw'] ?? ''));
            $siglaRaw = trim((string) ($row['sigla_variacao_raw'] ?? ''));
            if ($siglaRaw === '') {
                $siglaRaw = $tempModel->buscarVariacaoGradeDoCarrinho($id);
            }

            $row['quantidade'] = max(1, (int) ($row['quantidade'] ?? 1));
            $row['total_item'] = (float) ($row['total_item'] ?? 0);
            $row['total_item_formatado'] = Variacao::formatarValor($row['total_item']);
            $row['sigla_variacao'] = $siglaRaw !== '' ? "({$siglaRaw})" : '';
            $row['sabores'] = $sabores;
            $row['borda'] = $bordaId;
            $row['nome_borda'] = $nomeBorda;
            $row['adicionais'] = $tempModel->listarAdicionaisDoCarrinho($id, null, $sabores > 0);
            $row['ingredientes_removidos'] = $tempModel->listarIngredientesDoCarrinho($id);
            $row['guarnicoes'] = $tempModel->listarGuarnicoesDoCarrinho($id);
            $row['grades_selecionadas'] = $tempModel->listarGradesDoCarrinho($id, $produtoId);
            $row['sub_itens'] = [];

            $nomeProdutoTab = trim((string) ($row['nome_produto_tab'] ?? ''));
            $nomeProdutoRef = trim((string) ($row['nome_produto_ref'] ?? ''));
            $row['nome_produto'] = ($sabores > 0 && $nomeProdutoTab !== '')
                ? $nomeProdutoTab
                : ($nomeProdutoRef !== '' ? $nomeProdutoRef : $nomeProdutoTab);

            if ($produtoId <= 0 && $itemGrupo > 0) {
                $detalhesSabores = $this->carregarSaboresAgrupados($itemGrupo, null, $pedidoId);
                $row['nome_produto'] = $detalhesSabores['nome_combinado'];
                $row['sub_itens'] = $detalhesSabores['sub_itens'];
            } elseif (trim((string) ($row['nome_produto'] ?? '')) === '') {
                $row['nome_produto'] = 'Produto';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Carrega os 2 sabores associados a um item combinado no carrinho ou pedido.
     *
     * @return array{
     *   nome_combinado: string,
     *   nome_icone: string,
     *   foto: string,
     *   sub_itens: list<array<string, mixed>>
     * }
     */
    private function carregarSaboresAgrupados(int $itemGrupo, ?string $sessao, ?int $pedidoId): array
    {
        $pdo = Database::connection();
        if ($pedidoId !== null) {
            $stmt = $pdo->prepare(
                "SELECT c.*, COALESCE(p.nome, 'Produto') AS nome_produto,
                        COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                        COALESCE(cat.nome, '') AS nome_categoria
                 FROM carrinho c
                 LEFT JOIN produtos p ON p.id = c.produto
                 LEFT JOIN categorias cat ON cat.id = p.categoria
                 WHERE c.id_sabor = :item AND c.pedido = :pedido
                 ORDER BY c.id ASC"
            );
            $stmt->execute([':item' => $itemGrupo, ':pedido' => $pedidoId]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT c.*, COALESCE(p.nome, 'Produto') AS nome_produto,
                        COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                        COALESCE(cat.nome, '') AS nome_categoria
                 FROM carrinho c
                 LEFT JOIN produtos p ON p.id = c.produto
                 LEFT JOIN categorias cat ON cat.id = p.categoria
                 WHERE c.id_sabor = :item AND c.sessao = :sessao AND c.pedido = 0
                 ORDER BY c.id ASC"
            );
            $stmt->execute([':item' => $itemGrupo, ':sessao' => (string) $sessao]);
        }

        $rows = $stmt->fetchAll();
        $tempModel = new ItemTemporario();
        $nomes = [];
        $foto = '';
        $nomeCat = '';
        $subItens = [];

        foreach ($rows as $sub) {
            $subId = (int) ($sub['id'] ?? 0);
            $nomeProd = trim((string) ($sub['nome_produto'] ?? 'Produto'));
            $nomes[] = $nomeProd;
            if ($foto === '' && !empty($sub['foto_produto'])) {
                $foto = (string) $sub['foto_produto'];
            }
            if ($nomeCat === '' && !empty($sub['nome_categoria'])) {
                $nomeCat = (string) $sub['nome_categoria'];
            }

            $subItens[] = [
                'id' => $subId,
                'nome_produto' => $nomeProd,
                'obs' => trim((string) ($sub['obs'] ?? '')),
                'adicionais' => $tempModel->listarAdicionaisDoCarrinho($subId),
                'ingredientes_removidos' => $tempModel->listarIngredientesDoCarrinho($subId),
                'guarnicoes' => $tempModel->listarGuarnicoesDoCarrinho($subId),
            ];
        }

        $nomeCombinado = $nomes !== [] ? implode(' / ', $nomes) : '2 Sabores';
        $nomeIcone = $nomeCat !== '' ? "({$nomeCat}) 2 Sabores" : '2 Sabores';

        return [
            'nome_combinado' => $nomeCombinado,
            'nome_icone' => $nomeIcone,
            'foto' => $foto,
            'sub_itens' => $subItens,
        ];
    }

    public function limparAntigos(int $diasApagar): void
    {
        if ($diasApagar <= 0) {
            return;
        }

        $dataLimite = date('Y-m-d', strtotime("-{$diasApagar} days"));
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM carrinho WHERE data IS NOT NULL AND data < :limite AND pedido = 0');
        $stmt->execute([':limite' => $dataLimite]);
    }

    public function vincularAoPedido(string $sessao, int $pedidoId, ?int $clienteId = null): void
    {
        if ($sessao === '' || $pedidoId <= 0) {
            return;
        }

        $pdo = Database::connection();
        if ($clienteId !== null) {
            $stmt = $pdo->prepare(
                'UPDATE carrinho SET pedido = :pedido, cliente = :cliente WHERE sessao = :sessao AND pedido = 0'
            );
            $stmt->execute([
                ':pedido' => $pedidoId,
                ':cliente' => $clienteId,
                ':sessao' => $sessao,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE carrinho SET pedido = :pedido WHERE sessao = :sessao AND pedido = 0'
        );
        $stmt->execute([
            ':pedido' => $pedidoId,
            ':sessao' => $sessao,
        ]);
    }

    public function limparSessao(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    public function contarItens(?string $sessao = null): int
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return 0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM carrinho WHERE sessao = :sessao AND pedido = 0 AND id_sabor = 0');
        $stmt->execute([':sessao' => $sessaoAtiva]);

        return (int) $stmt->fetchColumn();
    }

    public function calcularSubtotal(?string $sessao = null): float
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(total_item), 0) FROM carrinho WHERE sessao = :sessao AND pedido = 0 AND id_sabor = 0'
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);

        return (float) $stmt->fetchColumn();
    }

    public function subtotalFormatado(?string $sessao = null): string
    {
        return Variacao::formatarValor($this->calcularSubtotal($sessao));
    }

    /**
     * Retorna os dados exibidos no ícone e popup do carrinho na barra de navegação.
     *
     * @return array{
     *     quantidade: int,
     *     titulo: string,
     *     mensagem: string,
     *     itens: list<array<string, mixed>>,
     *     subtotal_formatado: string
     * }
     */
    public function resumoPopup(): array
    {
        $itens = $this->listarItens();
        $quantidade = count($itens);
        $subtotal = 0.0;
        foreach ($itens as $item) {
            $subtotal += (float) ($item['total_item'] ?? 0);
        }

        $titulo = $quantidade === 1
            ? '1 Item Adicionado'
            : "{$quantidade} Itens Adicionados";

        return [
            'quantidade' => $quantidade,
            'titulo' => $titulo,
            'mensagem' => $quantidade === 0
                ? 'Seu carrinho está vazio.'
                : 'Confira os itens adicionados ao seu pedido.',
            'itens' => $itens,
            'subtotal_formatado' => Variacao::formatarValor($subtotal),
        ];
    }

    /**
     * Resumo de contadores da fila de cozinha / Pedidos Mesa (Módulo 17).
     *
     * @return array{
     *     total_aguardando: int,
     *     total_preparando: int,
     *     total_pronto: int,
     *     total_pedidos: int,
     *     id_ult_pedido: int
     * }
     */
    public function resumoPedidosMesa(): array
    {
        $pdo = Database::connection();
        $condMesa = "mesa ~ '^[1-9][0-9]*$'";

        $aguardando = (int) $pdo->query(
            "SELECT COUNT(*) FROM carrinho WHERE status = 'Aguardando' AND {$condMesa}"
        )->fetchColumn();

        $preparando = (int) $pdo->query(
            "SELECT COUNT(*) FROM carrinho WHERE status = 'Preparando' AND {$condMesa}"
        )->fetchColumn();

        $pronto = (int) $pdo->query(
            "SELECT COUNT(*) FROM carrinho WHERE status = 'Pronto' AND {$condMesa}"
        )->fetchColumn();

        $ult = (int) $pdo->query(
            "SELECT COALESCE(MAX(id), 0) FROM carrinho
             WHERE status IN ('Aguardando', 'Preparando', 'Pronto') AND {$condMesa}"
        )->fetchColumn();

        return [
            'total_aguardando' => $aguardando,
            'total_preparando' => $preparando,
            'total_pronto' => $pronto,
            'total_pedidos' => $aguardando + $preparando + $pronto,
            'id_ult_pedido' => $ult,
        ];
    }

    /**
     * Lista os itens de mesas em preparo na cozinha (Módulo 17 - pedidos_mesa).
     *
     * @return list<array<string, mixed>>
     */
    public function listarPedidosMesa(string $statusFiltro = ''): array
    {
        $pdo = Database::connection();
        $where = [
            "c.mesa ~ '^[1-9][0-9]*$'",
            "c.status IN ('Aguardando', 'Preparando', 'Pronto')",
        ];
        $params = [];

        if (in_array($statusFiltro, ['Aguardando', 'Preparando', 'Pronto'], true)) {
            $where[] = 'c.status = :status';
            $params[':status'] = $statusFiltro;
        }

        $sql = "SELECT
                    c.*,
                    COALESCE(c.nome_produto, '') AS nome_produto_tab,
                    COALESCE(p.nome, '') AS nome_produto_ref,
                    COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto,
                    COALESCE(v.sigla, '') AS sigla_variacao_raw,
                    COALESCE(b.nome, '') AS nome_borda_raw,
                    COALESCE(m.nome, c.mesa) AS nome_mesa,
                    COALESCE(u.nome, '') AS nome_garcon
                FROM carrinho c
                LEFT JOIN produtos p ON p.id = c.produto
                LEFT JOIN variacoes v ON v.id = c.variacao
                LEFT JOIN bordas b ON b.id = c.borda
                LEFT JOIN abertura_mesa am ON am.id = CASE WHEN c.mesa ~ '^[0-9]+$' THEN CAST(c.mesa AS INTEGER) ELSE 0 END
                LEFT JOIN mesas m ON m.id = am.mesa
                LEFT JOIN usuarios u ON u.id = am.garcon
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.hora ASC NULLS LAST, c.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $tempModel = new ItemTemporario();
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $produtoId = (int) ($row['produto'] ?? 0);
            $sabores = (int) ($row['sabores'] ?? 0);
            $siglaRaw = trim((string) ($row['sigla_variacao_raw'] ?? ''));
            if ($siglaRaw === '') {
                $siglaRaw = $tempModel->buscarVariacaoGradeDoCarrinho($id);
            }

            $nomeProdutoTab = trim((string) ($row['nome_produto_tab'] ?? ''));
            $nomeProduto = trim((string) ($row['nome_produto_ref'] ?? ''));
            if ($sabores > 0 && $nomeProdutoTab !== '') {
                $nomeProduto = $nomeProdutoTab;
            } elseif ($nomeProduto === '' && $nomeProdutoTab !== '') {
                $nomeProduto = $nomeProdutoTab;
            }
            if ($nomeProduto === '') {
                $nomeProduto = 'Produto';
            }

            $row['nome_produto'] = $nomeProduto;
            $row['sigla_variacao'] = $siglaRaw !== '' ? "({$siglaRaw})" : '';
            $row['nome_borda'] = trim((string) ($row['nome_borda_raw'] ?? ''));
            $row['hora_curta'] = substr((string) ($row['hora'] ?? ''), 0, 5);
            $row['adicionais'] = $tempModel->listarAdicionaisDoCarrinho($id, null, $sabores > 0);
            $row['guarnicoes'] = $tempModel->listarGuarnicoesDoCarrinho($id);
            $row['ingredientes_removidos'] = $tempModel->listarIngredientesDoCarrinho($id);
            $row['grades_selecionadas'] = $tempModel->listarGradesDoCarrinho($id, $produtoId);
        }
        unset($row);

        return $rows;
    }

    public function mudarStatusItemMesa(int $id, string $status): void
    {
        if ($id <= 0) {
            return;
        }

        $permitidos = ['Aguardando', 'Preparando', 'Pronto', 'Finalizado', 'Cancelado'];
        if (!in_array($status, $permitidos, true)) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE carrinho SET status = :status WHERE id = :id');
        $stmt->execute([
            ':status' => $status,
            ':id' => $id,
        ]);
    }

    /**
     * Busca um item individual de mesa pelo ID do carrinho com todos os detalhes para o Comprovante de Item da Cozinha (Módulo 18).
     *
     * @return array<string, mixed>|null
     */
    public function buscarItemMesaPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                c.*,
                COALESCE(c.nome_produto, '') AS nome_produto_tab,
                COALESCE(p.nome, '') AS nome_produto_ref,
                COALESCE(v.sigla, '') AS sigla_variacao_raw,
                COALESCE(b.nome, '') AS nome_borda_raw,
                COALESCE(m.nome, c.mesa) AS nome_mesa,
                COALESCE(u.nome, '') AS nome_garcon
             FROM carrinho c
             LEFT JOIN produtos p ON p.id = c.produto
             LEFT JOIN variacoes v ON v.id = c.variacao
             LEFT JOIN bordas b ON b.id = c.borda
             LEFT JOIN abertura_mesa am ON am.id = CASE WHEN c.mesa ~ '^[0-9]+$' THEN CAST(c.mesa AS INTEGER) ELSE 0 END
             LEFT JOIN mesas m ON m.id = am.mesa
             LEFT JOIN usuarios u ON u.id = am.garcon
             WHERE c.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $tempModel = new ItemTemporario();
        $produtoId = (int) ($row['produto'] ?? 0);
        $sabores = (int) ($row['sabores'] ?? 0);
        $siglaRaw = trim((string) ($row['sigla_variacao_raw'] ?? ''));
        if ($siglaRaw === '') {
            $siglaRaw = $tempModel->buscarVariacaoGradeDoCarrinho($id);
        }

        $nomeProdutoTab = trim((string) ($row['nome_produto_tab'] ?? ''));
        $nomeProduto = trim((string) ($row['nome_produto_ref'] ?? ''));
        if ($sabores > 0 && $nomeProdutoTab !== '') {
            $nomeProduto = $nomeProdutoTab;
        } elseif ($nomeProduto === '' && $nomeProdutoTab !== '') {
            $nomeProduto = $nomeProdutoTab;
        }
        if ($nomeProduto === '') {
            $nomeProduto = 'Produto';
        }

        $row['nome_produto'] = $nomeProduto;
        $row['sigla_variacao'] = $siglaRaw !== '' ? "({$siglaRaw})" : '';
        $row['nome_borda'] = trim((string) ($row['nome_borda_raw'] ?? ''));
        $row['hora_curta'] = substr((string) ($row['hora'] ?? ''), 0, 5);
        $row['total_item_formatado'] = Variacao::formatarValor((float) ($row['total_item'] ?? 0));
        $row['adicionais'] = $tempModel->listarAdicionaisDoCarrinho($id, null, $sabores > 0);
        $row['guarnicoes'] = $tempModel->listarGuarnicoesDoCarrinho($id);
        $row['ingredientes_removidos'] = $tempModel->listarIngredientesDoCarrinho($id);
        $row['grades_selecionadas'] = $tempModel->listarGradesDoCarrinho($id, $produtoId);

        return $row;
    }
}
