<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class ItemTemporario
{
    public function alternarAdicional(string $sessao, int $adicionalId, string $acao, string $categoria = ''): void
    {
        if ($sessao === '' || $adicionalId <= 0) {
            return;
        }

        $pdo = Database::connection();
        $catFlag = $categoria === 'Sim' ? 'Sim' : '';

        if ($acao !== 'Não') {
            $check = $pdo->prepare(
                "SELECT id FROM temp
                 WHERE sessao = :sessao AND tabela = 'adicionais' AND id_item = :id_item AND carrinho = 0 AND COALESCE(categoria, '') = :categoria
                 LIMIT 1"
            );
            $check->execute([
                ':sessao' => $sessao,
                ':id_item' => $adicionalId,
                ':categoria' => $catFlag,
            ]);

            if ($check->fetch() === false) {
                $stmt = $pdo->prepare(
                    "INSERT INTO temp (sessao, tabela, id_item, carrinho, data, categoria)
                     VALUES (:sessao, 'adicionais', :id_item, 0, CURRENT_DATE, :categoria)"
                );
                $stmt->execute([
                    ':sessao' => $sessao,
                    ':id_item' => $adicionalId,
                    ':categoria' => $catFlag,
                ]);
            }
            return;
        }

        $stmt = $pdo->prepare(
            "DELETE FROM temp
             WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'adicionais' AND carrinho = 0"
        );
        $stmt->execute([
            ':id_item' => $adicionalId,
            ':sessao' => $sessao,
        ]);
    }

    /**
     * Define a quantidade de um adicional da categoria (Módulo 15: pizza com +/- nos adicionais).
     */
    public function definirQuantidadeAdicionalCategoria(string $sessao, int $adicionalId, int $quantidade): void
    {
        if ($sessao === '' || $adicionalId <= 0) {
            return;
        }

        $pdo = Database::connection();

        if ($quantidade <= 0) {
            $pdo->prepare(
                "DELETE FROM temp
                 WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'adicionais' AND carrinho = 0 AND COALESCE(categoria, '') = 'Sim'"
            )->execute([
                ':id_item' => $adicionalId,
                ':sessao' => $sessao,
            ]);
            return;
        }

        $adc = (new AdicionalCategoria())->buscarPorId($adicionalId);
        $valorAdc = $adc !== null ? (float) ($adc['valor'] ?? 0) : 0.0;

        $check = $pdo->prepare(
            "SELECT id FROM temp
             WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'adicionais' AND carrinho = 0 AND COALESCE(categoria, '') = 'Sim'
             LIMIT 1"
        );
        $check->execute([
            ':id_item' => $adicionalId,
            ':sessao' => $sessao,
        ]);

        if ($check->fetch() !== false) {
            $pdo->prepare(
                "UPDATE temp
                 SET quantidade = :quantidade, valor_item = :valor_item
                 WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'adicionais' AND carrinho = 0 AND COALESCE(categoria, '') = 'Sim'"
            )->execute([
                ':quantidade' => $quantidade,
                ':valor_item' => round($valorAdc, 2),
                ':id_item' => $adicionalId,
                ':sessao' => $sessao,
            ]);
            return;
        }

        $pdo->prepare(
            "INSERT INTO temp (sessao, tabela, id_item, carrinho, data, categoria, quantidade, valor_item)
             VALUES (:sessao, 'adicionais', :id_item, 0, CURRENT_DATE, 'Sim', :quantidade, :valor_item)"
        )->execute([
            ':sessao' => $sessao,
            ':id_item' => $adicionalId,
            ':quantidade' => $quantidade,
            ':valor_item' => round($valorAdc, 2),
        ]);
    }

    public function limparPendentes(string $sessao): void
    {
        if ($sessao === '') {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM temp WHERE carrinho = 0 AND sessao = :sessao');
        $stmt->execute([':sessao' => $sessao]);
    }

    /**
     * Salva ou atualiza a seleção de um item de grade usando preço, tipo, tipagem e limites
     * autoritativos do banco de dados (nunca confiando nos valores enviados pelo cliente).
     */
    public function salvarItemGrade(
        string $sessao,
        int $itemId,
        int $gradeId,
        float $valor = 0.0,
        string $tipo = '',
        int $quantidade = 1,
        string $tipagem = ''
    ): string {
        if ($sessao === '' || $itemId <= 0 || $gradeId <= 0) {
            return 'Item inválido!';
        }

        $pdo = Database::connection();

        $stmtAuth = $pdo->prepare(
            "SELECT
                ig.id,
                ig.produto,
                ig.grade,
                ig.valor,
                ig.limite AS limite_item,
                g.tipo_item,
                g.valor_item AS tipagem,
                g.limite AS limite_grade
             FROM itens_grade ig
             INNER JOIN grades g ON g.id = ig.grade
             WHERE ig.id = :item_id
               AND ig.grade = :grade_id
               AND ig.ativo = 'Sim'
               AND g.ativo = 'Sim'
             LIMIT 1"
        );
        $stmtAuth->execute([
            ':item_id' => $itemId,
            ':grade_id' => $gradeId,
        ]);
        $itemAuth = $stmtAuth->fetch();
        if (!is_array($itemAuth)) {
            return 'Item de grade não encontrado ou inativo!';
        }

        $tipoAutoritativo = trim((string) ($itemAuth['tipo_item'] ?? ''));
        $tipagemAutoritativa = trim((string) ($itemAuth['tipagem'] ?? ''));
        $valorAutoritativo = $tipagemAutoritativa === 'Sem Valor'
            ? 0.0
            : max(0.0, round((float) ($itemAuth['valor'] ?? 0), 2));
        $limiteItem = max(0, (int) ($itemAuth['limite_item'] ?? 0));
        $limiteGrade = max(0, (int) ($itemAuth['limite_grade'] ?? 0));

        $pdo->beginTransaction();

        try {
            if ($tipoAutoritativo === '1 de Cada') {
                $check = $pdo->prepare(
                    'SELECT id FROM temp WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao AND id_item = :id_item LIMIT 1'
                );
                $check->execute([
                    ':grade' => $gradeId,
                    ':sessao' => $sessao,
                    ':id_item' => $itemId,
                ]);
                if ($check->fetch() !== false) {
                    $pdo->prepare(
                        'DELETE FROM temp WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao AND id_item = :id_item'
                    )->execute([
                        ':grade' => $gradeId,
                        ':sessao' => $sessao,
                        ':id_item' => $itemId,
                    ]);
                    $pdo->commit();
                    return 'Alterado com Sucesso';
                }

                if ($limiteGrade > 0) {
                    $cntStmt = $pdo->prepare(
                        'SELECT COUNT(*) FROM temp WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao'
                    );
                    $cntStmt->execute([':grade' => $gradeId, ':sessao' => $sessao]);
                    if ((int) $cntStmt->fetchColumn() >= $limiteGrade) {
                        $pdo->rollBack();
                        return "O limite para essa escolha é de {$limiteGrade} itens!";
                    }
                }

                $quantidade = 1;
            } elseif ($tipoAutoritativo === 'Único' || $tipoAutoritativo === 'Variação') {
                $quantidade = 1;
                $pdo->prepare(
                    'DELETE FROM temp WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao'
                )->execute([
                    ':grade' => $gradeId,
                    ':sessao' => $sessao,
                ]);
            } elseif ($quantidade <= 0) {
                $pdo->prepare(
                    'DELETE FROM temp WHERE id_item = :id_item AND carrinho = 0 AND sessao = :sessao AND grade = :grade'
                )->execute([
                    ':id_item' => $itemId,
                    ':sessao' => $sessao,
                    ':grade' => $gradeId,
                ]);
                $pdo->commit();
                return 'Alterado com Sucesso';
            } else {
                if ($limiteItem > 0 && $quantidade > $limiteItem) {
                    $pdo->rollBack();
                    return "A quantidade deste item não pode ser maior que {$limiteItem}!";
                }

                if ($limiteGrade > 0) {
                    $sumStmt = $pdo->prepare(
                        'SELECT COALESCE(SUM(GREATEST(1, COALESCE(quantidade, 1))), 0)
                         FROM temp
                         WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao AND id_item <> :id_item'
                    );
                    $sumStmt->execute([
                        ':grade' => $gradeId,
                        ':sessao' => $sessao,
                        ':id_item' => $itemId,
                    ]);
                    $outros = (int) $sumStmt->fetchColumn();
                    if (($outros + $quantidade) > $limiteGrade) {
                        $pdo->rollBack();
                        return "O limite para esta seção é de {$limiteGrade} itens!";
                    }
                }

                $pdo->prepare(
                    'DELETE FROM temp WHERE id_item = :id_item AND carrinho = 0 AND sessao = :sessao AND grade = :grade'
                )->execute([
                    ':id_item' => $itemId,
                    ':sessao' => $sessao,
                    ':grade' => $gradeId,
                ]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO temp (sessao, tabela, id_item, carrinho, data, grade, valor_item, quantidade, tipagem)
                 VALUES (:sessao, :tabela, :id_item, 0, CURRENT_DATE, :grade, :valor_item, :quantidade, :tipagem)'
            );
            $stmt->execute([
                ':sessao' => $sessao,
                ':tabela' => mb_substr($tipoAutoritativo, 0, 25),
                ':id_item' => $itemId,
                ':grade' => $gradeId,
                ':valor_item' => $valorAutoritativo,
                ':quantidade' => $quantidade,
                ':tipagem' => mb_substr($tipagemAutoritativa, 0, 35),
            ]);

            $pdo->commit();
            return 'Alterado com Sucesso';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Calcula o total da grade de forma autoritativa consultando `produtos`, `grades` e `itens_grade`.
     *
     * @return array{total: float, total_formatado: string, valor_produto: float}
     */
    public function calcularTotalGrade(string $sessao, int $produtoId): array
    {
        $produto = (new Produto())->buscarPorId($produtoId);
        if ($produto === null || (string) ($produto['ativo'] ?? 'Sim') !== 'Sim') {
            return ['total' => 0.0, 'total_formatado' => '0,00', 'valor_produto' => 0.0];
        }

        $pdo = Database::connection();
        $valPromo = (float) ($produto['val_promocional'] ?? 0);
        $valorProduto = (((string) ($produto['promocao'] ?? 'Não')) === 'Sim' && $valPromo > 0)
            ? max(0.0, round($valPromo, 2))
            : max(0.0, round((float) ($produto['valor_venda'] ?? 0), 2));
        $valorTotalDoItem = $valorProduto;

        $stmtSelecoes = $pdo->prepare(
            "SELECT
                t.id AS temp_id,
                GREATEST(1, COALESCE(t.quantidade, 1)) AS quantidade,
                ig.valor AS valor_autoritativo,
                g.tipo_item,
                g.valor_item AS tipagem
             FROM temp t
             INNER JOIN itens_grade ig ON ig.id = t.id_item AND ig.grade = t.grade AND ig.ativo = 'Sim'
             INNER JOIN grades g ON g.id = t.grade AND g.produto = :produto AND g.ativo = 'Sim'
             WHERE t.sessao = :sessao
               AND t.carrinho = 0
             ORDER BY t.id ASC"
        );
        $stmtSelecoes->execute([
            ':produto' => $produtoId,
            ':sessao' => $sessao,
        ]);
        $selecoes = $stmtSelecoes->fetchAll();

        foreach ($selecoes as $sel) {
            if ((string) ($sel['tipo_item'] ?? '') === 'Variação' && $valorTotalDoItem <= 0) {
                $valorTotalDoItem = max(0.0, round((float) ($sel['valor_autoritativo'] ?? 0), 2));
            }
        }

        $pdo->prepare(
            "UPDATE temp
             SET valor_item = :valor
             WHERE sessao = :sessao
               AND carrinho = 0
               AND tipagem = 'Produto'
               AND grade IN (SELECT id FROM grades WHERE produto = :produto AND ativo = 'Sim')"
        )->execute([
            ':valor' => round($valorTotalDoItem, 2),
            ':sessao' => $sessao,
            ':produto' => $produtoId,
        ]);

        $totalDosItens = $valorProduto;
        $possuiMultiploProduto = false;
        foreach ($selecoes as $sel) {
            $tipagem = (string) ($sel['tipagem'] ?? '');
            $tipoItem = (string) ($sel['tipo_item'] ?? '');
            $qtd = max(1, (int) ($sel['quantidade'] ?? 1));

            if ($tipagem === 'Produto') {
                $valorUnit = $valorTotalDoItem;
                if ($tipoItem === 'Múltiplo') {
                    $possuiMultiploProduto = true;
                }
            } elseif ($tipagem === 'Sem Valor') {
                $valorUnit = 0.0;
            } else {
                $valorUnit = max(0.0, round((float) ($sel['valor_autoritativo'] ?? 0), 2));
            }

            $totalDosItens += $valorUnit * $qtd;
        }

        if ($possuiMultiploProduto) {
            $totalDosItens -= $valorTotalDoItem;
        }

        $totalDosItens = max(0.0, round($totalDosItens, 2));

        return [
            'total' => $totalDosItens,
            'total_formatado' => Variacao::formatarValor($totalDosItens),
            'valor_produto' => round($valorTotalDoItem, 2),
        ];
    }

    public function buscarVariacaoGradeDoCarrinho(int $carrinhoId): string
    {
        if ($carrinhoId <= 0) {
            return '';
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(ig.texto, '') AS texto
             FROM temp t
             INNER JOIN itens_grade ig ON ig.id = t.id_item
             WHERE t.carrinho = :carrinho AND t.tabela = 'Variação'
             ORDER BY t.id DESC
             LIMIT 1"
        );
        $stmt->execute([':carrinho' => $carrinhoId]);
        $val = $stmt->fetchColumn();

        return is_string($val) ? trim($val) : '';
    }

    /**
     * Retorna os itens de grade selecionados (exceto Variação) agrupados por grade.
     *
     * @return list<array{nome_comprovante: string, tipo_item: string, itens: list<array{texto: string, quantidade: int}>}>
     */
    public function listarGradesDoCarrinho(int $carrinhoId, int $produtoId): array
    {
        if ($carrinhoId <= 0 || $produtoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                g.id AS grade_id,
                g.nome_comprovante,
                g.texto AS grade_texto,
                g.tipo_item,
                t.quantidade,
                COALESCE(ig.texto, '') AS item_texto
             FROM grades g
             INNER JOIN temp t ON t.grade = g.id AND t.carrinho = :carrinho
             INNER JOIN itens_grade ig ON ig.id = t.id_item
             WHERE g.produto = :produto
               AND g.tipo_item <> 'Variação'
             ORDER BY g.id ASC, t.id ASC"
        );
        $stmt->execute([
            ':carrinho' => $carrinhoId,
            ':produto' => $produtoId,
        ]);
        $rows = $stmt->fetchAll();

        if ($rows === []) {
            return [];
        }

        $agrupado = [];
        foreach ($rows as $row) {
            $gradeId = (int) ($row['grade_id'] ?? 0);
            if (!isset($agrupado[$gradeId])) {
                $nomeComp = trim((string) ($row['nome_comprovante'] ?? ''));
                if ($nomeComp === '') {
                    $nomeComp = trim((string) ($row['grade_texto'] ?? 'Opções'));
                }
                $agrupado[$gradeId] = [
                    'nome_comprovante' => $nomeComp,
                    'tipo_item' => (string) ($row['tipo_item'] ?? ''),
                    'itens' => [],
                ];
            }

            $agrupado[$gradeId]['itens'][] = [
                'texto' => (string) ($row['item_texto'] ?? ''),
                'quantidade' => max(1, (int) ($row['quantidade'] ?? 1)),
            ];
        }

        return array_values($agrupado);
    }

    public function alternarIngrediente(string $sessao, int $ingredienteId, string $acao): void
    {
        if ($sessao === '' || $ingredienteId <= 0) {
            return;
        }

        $pdo = Database::connection();

        // Na tabela temp, ingredientes registrados significam ingredientes REMOVIDOS pelo cliente.
        if ($acao === 'Não') {
            $check = $pdo->prepare(
                "SELECT id FROM temp
                 WHERE sessao = :sessao AND tabela = 'ingredientes' AND id_item = :id_item AND carrinho = 0
                 LIMIT 1"
            );
            $check->execute([
                ':sessao' => $sessao,
                ':id_item' => $ingredienteId,
            ]);

            if ($check->fetch() === false) {
                $stmt = $pdo->prepare(
                    "INSERT INTO temp (sessao, tabela, id_item, carrinho, data)
                     VALUES (:sessao, 'ingredientes', :id_item, 0, CURRENT_DATE)"
                );
                $stmt->execute([
                    ':sessao' => $sessao,
                    ':id_item' => $ingredienteId,
                ]);
            }
            return;
        }

        $stmt = $pdo->prepare(
            "DELETE FROM temp
             WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'ingredientes' AND carrinho = 0"
        );
        $stmt->execute([
            ':id_item' => $ingredienteId,
            ':sessao' => $sessao,
        ]);
    }

    public function alternarGuarnicao(string $sessao, int $guarnicaoId, string $acao): string
    {
        if ($sessao === '' || $guarnicaoId <= 0) {
            return 'Alterado com Sucesso';
        }

        $pdo = Database::connection();

        if ($acao !== 'Não') {
            $guarnicao = (new Guarnicao())->buscarPorId($guarnicaoId);
            if ($guarnicao === null) {
                return 'Guarnição não encontrada!';
            }

            $produtoId = (int) ($guarnicao['produto'] ?? 0);
            $produto = (new Produto())->buscarPorId($produtoId);
            $limite = max(0, (int) ($produto['guarnicoes'] ?? 0));

            $cntStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM temp WHERE sessao = :sessao AND tabela = 'guarnicoes' AND carrinho = 0"
            );
            $cntStmt->execute([':sessao' => $sessao]);
            $totalAtual = (int) $cntStmt->fetchColumn();

            if ($limite > 0 && $totalAtual >= $limite) {
                return "Você não pode escolher mais de {$limite} Guarnições!";
            }

            $check = $pdo->prepare(
                "SELECT id FROM temp
                 WHERE sessao = :sessao AND tabela = 'guarnicoes' AND id_item = :id_item AND carrinho = 0
                 LIMIT 1"
            );
            $check->execute([':sessao' => $sessao, ':id_item' => $guarnicaoId]);
            if ($check->fetch() === false) {
                $ins = $pdo->prepare(
                    "INSERT INTO temp (sessao, tabela, id_item, carrinho, data)
                     VALUES (:sessao, 'guarnicoes', :id_item, 0, CURRENT_DATE)"
                );
                $ins->execute([':sessao' => $sessao, ':id_item' => $guarnicaoId]);
            }

            return 'Alterado com Sucesso';
        }

        $del = $pdo->prepare(
            "DELETE FROM temp
             WHERE id_item = :id_item AND sessao = :sessao AND tabela = 'guarnicoes' AND carrinho = 0"
        );
        $del->execute([':id_item' => $guarnicaoId, ':sessao' => $sessao]);

        return 'Alterado com Sucesso';
    }

    /**
     * Retorna um mapa [id_item => true] dos itens registrados na tabela temp para a sessão.
     *
     * @return array<int, true>
     */
    public function listarIdsSelecionados(string $sessao, string $tabela, int $carrinhoId = 0): array
    {
        if ($sessao === '') {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id_item FROM temp WHERE sessao = :sessao AND tabela = :tabela AND carrinho = :carrinho'
        );
        $stmt->execute([
            ':sessao' => $sessao,
            ':tabela' => $tabela,
            ':carrinho' => $carrinhoId,
        ]);

        $mapa = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $itemId) {
            $mapa[(int) $itemId] = true;
        }

        return $mapa;
    }

    public function somarAdicionaisSelecionados(string $sessao, int $produtoId, int $carrinhoId = 0): float
    {
        if ($sessao === '' || $produtoId <= 0) {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(a.valor), 0)
             FROM temp t
             INNER JOIN adicionais a ON a.id = t.id_item AND a.produto = :produto
             WHERE t.sessao = :sessao
               AND t.tabela = 'adicionais'
               AND t.carrinho = :carrinho"
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':sessao' => $sessao,
            ':carrinho' => $carrinhoId,
        ]);

        return (float) $stmt->fetchColumn();
    }

    public function somarAdicionaisCategoriaSelecionados(string $sessao, int $carrinhoId = 0): float
    {
        if ($sessao === '') {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(ac.valor * GREATEST(1, COALESCE(t.quantidade, 1))), 0)
             FROM temp t
             INNER JOIN adicionais_cat ac ON ac.id = t.id_item
             WHERE t.sessao = :sessao
               AND t.tabela = 'adicionais'
               AND t.carrinho = :carrinho"
        );
        $stmt->execute([
            ':sessao' => $sessao,
            ':carrinho' => $carrinhoId,
        ]);

        return (float) $stmt->fetchColumn();
    }

    public function vincularAdicionaisCategoriaAoCarrinho(string $sessao, int $carrinhoId): void
    {
        if ($sessao === '' || $carrinhoId <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE temp SET carrinho = :carrinho WHERE sessao = :sessao AND carrinho = 0'
        );
        $stmt->execute([
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
        ]);
    }

    public function vincularAoCarrinho(string $sessao, int $produtoId, int $carrinhoId): void
    {
        if ($sessao === '' || $carrinhoId <= 0) {
            return;
        }

        $pdo = Database::connection();

        // Vincula apenas adicionais e ingredientes pertencentes ao produto adicionado
        $updateAdc = $pdo->prepare(
            "UPDATE temp SET carrinho = :carrinho
             WHERE sessao = :sessao
               AND carrinho = 0
               AND tabela = 'adicionais'
               AND id_item IN (SELECT id FROM adicionais WHERE produto = :produto)"
        );
        $updateAdc->execute([
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
            ':produto' => $produtoId,
        ]);

        $updateIng = $pdo->prepare(
            "UPDATE temp SET carrinho = :carrinho
             WHERE sessao = :sessao
               AND carrinho = 0
               AND tabela = 'ingredientes'
               AND id_item IN (SELECT id FROM ingredientes WHERE produto = :produto)"
        );
        $updateIng->execute([
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
            ':produto' => $produtoId,
        ]);

        $updateGuar = $pdo->prepare(
            "UPDATE temp SET carrinho = :carrinho
             WHERE sessao = :sessao
               AND carrinho = 0
               AND tabela = 'guarnicoes'
               AND id_item IN (SELECT id FROM guarnicoes WHERE produto = :produto)"
        );
        $updateGuar->execute([
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
            ':produto' => $produtoId,
        ]);

        // Vincula itens de grade do produto (Módulo 14)
        $updateGrades = $pdo->prepare(
            'UPDATE temp SET carrinho = :carrinho
             WHERE sessao = :sessao
               AND carrinho = 0
               AND grade > 0'
        );
        $updateGrades->execute([
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
        ]);

        // Limpa eventuais seleções pendentes órfãs de outros produtos abandonados
        $cleanup = $pdo->prepare('DELETE FROM temp WHERE sessao = :sessao AND carrinho = 0');
        $cleanup->execute([':sessao' => $sessao]);
    }

    public function excluirPorCarrinho(string $sessao, int $carrinhoId): void
    {
        if ($sessao === '' || $carrinhoId <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM temp WHERE sessao = :sessao AND carrinho = :carrinho');
        $stmt->execute([
            ':sessao' => $sessao,
            ':carrinho' => $carrinhoId,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarAdicionaisDoCarrinho(int $carrinhoId, ?string $sessao = null, bool $daCategoria = false): array
    {
        if ($carrinhoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        if ($daCategoria) {
            $sql = "SELECT
                        t.id AS id_temp,
                        t.id_item,
                        GREATEST(1, COALESCE(t.quantidade, 1)) AS quantidade,
                        COALESCE(ac.nome, '') AS nome,
                        COALESCE(ac.valor, 0) AS valor
                    FROM temp t
                    INNER JOIN adicionais_cat ac ON ac.id = t.id_item
                    WHERE t.carrinho = :carrinho
                      AND t.tabela = 'adicionais'";
        } else {
            $sql = "SELECT
                        t.id AS id_temp,
                        t.id_item,
                        GREATEST(1, COALESCE(t.quantidade, 1)) AS quantidade,
                        CASE
                            WHEN COALESCE(t.categoria, '') = 'Sim' THEN COALESCE(ac.nome, '')
                            ELSE COALESCE(a.nome, '')
                        END AS nome,
                        CASE
                            WHEN COALESCE(t.categoria, '') = 'Sim' THEN COALESCE(ac.valor, 0)
                            ELSE COALESCE(a.valor, 0)
                        END AS valor
                    FROM temp t
                    LEFT JOIN adicionais a ON a.id = t.id_item AND COALESCE(t.categoria, '') <> 'Sim'
                    LEFT JOIN adicionais_cat ac ON ac.id = t.id_item AND COALESCE(t.categoria, '') = 'Sim'
                    WHERE t.carrinho = :carrinho
                      AND t.tabela = 'adicionais'
                      AND (
                          (COALESCE(t.categoria, '') = 'Sim' AND ac.id IS NOT NULL)
                          OR (COALESCE(t.categoria, '') <> 'Sim' AND a.id IS NOT NULL)
                      )";
        }
        $params = [':carrinho' => $carrinhoId];

        if ($sessao !== null && $sessao !== '') {
            $sql .= ' AND t.sessao = :sessao';
            $params[':sessao'] = $sessao;
        }

        $sql .= ' ORDER BY t.id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $qtdTemp = max(1, (int) ($row['quantidade'] ?? 1));
            $valorUnit = (float) ($row['valor'] ?? 0);
            $row['quantidade'] = $qtdTemp;
            $row['valor_unitario'] = $valorUnit;
            $row['valor'] = round($valorUnit * $qtdTemp, 2);
            $row['valor_formatado'] = Variacao::formatarValor($row['valor']);
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarIngredientesDoCarrinho(int $carrinhoId): array
    {
        if ($carrinhoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                t.id AS id_temp,
                t.id_item,
                COALESCE(i.nome, '') AS nome
             FROM temp t
             INNER JOIN ingredientes i ON i.id = t.id_item
             WHERE t.carrinho = :carrinho
               AND t.tabela = 'ingredientes'
             ORDER BY t.id ASC"
        );
        $stmt->execute([':carrinho' => $carrinhoId]);

        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarGuarnicoesDoCarrinho(int $carrinhoId): array
    {
        if ($carrinhoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                t.id AS id_temp,
                t.id_item,
                COALESCE(g.nome, '') AS nome
             FROM temp t
             INNER JOIN guarnicoes g ON g.id = t.id_item
             WHERE t.carrinho = :carrinho
               AND t.tabela = 'guarnicoes'
             ORDER BY t.id ASC"
        );
        $stmt->execute([':carrinho' => $carrinhoId]);

        return $stmt->fetchAll();
    }

    public function excluirAdicionalDoCarrinho(string $sessao, int $tempId, int $carrinhoId): ?float
    {
        if ($sessao === '' || $tempId <= 0 || $carrinhoId <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                t.id,
                GREATEST(1, COALESCE(t.quantidade, 1)) AS quantidade,
                CASE
                    WHEN COALESCE(t.categoria, '') = 'Sim' THEN COALESCE(ac.valor, 0)
                    ELSE COALESCE(a.valor, 0)
                END AS valor
             FROM temp t
             LEFT JOIN adicionais a ON a.id = t.id_item AND COALESCE(t.categoria, '') <> 'Sim'
             LEFT JOIN adicionais_cat ac ON ac.id = t.id_item AND COALESCE(t.categoria, '') = 'Sim'
             WHERE t.id = :id
               AND t.carrinho = :carrinho
               AND t.sessao = :sessao
               AND t.tabela = 'adicionais'
             LIMIT 1"
        );
        $stmt->execute([
            ':id' => $tempId,
            ':carrinho' => $carrinhoId,
            ':sessao' => $sessao,
        ]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $del = $pdo->prepare('DELETE FROM temp WHERE id = :id');
        $del->execute([':id' => $tempId]);

        $qtdTemp = max(1, (int) ($row['quantidade'] ?? 1));
        return round(((float) ($row['valor'] ?? 0)) * $qtdTemp, 2);
    }

    public function limparAntigos(int $diasApagar): void
    {
        if ($diasApagar <= 0) {
            return;
        }

        $dataLimite = date('Y-m-d', strtotime("-{$diasApagar} days"));
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM temp WHERE data IS NOT NULL AND data < :limite');
        $stmt->execute([':limite' => $dataLimite]);
    }
}
