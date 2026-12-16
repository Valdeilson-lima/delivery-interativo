<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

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

    public function salvarItemGrade(
        string $sessao,
        int $itemId,
        int $gradeId,
        float $valor,
        string $tipo,
        int $quantidade,
        string $tipagem
    ): void {
        if ($sessao === '' || $itemId <= 0 || $gradeId <= 0) {
            return;
        }

        $pdo = Database::connection();

        if ($tipo === '1 de Cada') {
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
                return;
            }
            $quantidade = 1;
        }

        if ($quantidade <= 0) {
            $pdo->prepare(
                'DELETE FROM temp WHERE id_item = :id_item AND carrinho = 0 AND sessao = :sessao AND grade = :grade'
            )->execute([
                ':id_item' => $itemId,
                ':sessao' => $sessao,
                ':grade' => $gradeId,
            ]);
            return;
        }

        if ($tipo === 'Múltiplo') {
            $pdo->prepare(
                'DELETE FROM temp WHERE id_item = :id_item AND carrinho = 0 AND sessao = :sessao AND grade = :grade'
            )->execute([
                ':id_item' => $itemId,
                ':sessao' => $sessao,
                ':grade' => $gradeId,
            ]);
        }

        if ($tipo === 'Único' || $tipo === 'Variação') {
            $pdo->prepare(
                'DELETE FROM temp WHERE grade = :grade AND carrinho = 0 AND sessao = :sessao'
            )->execute([
                ':grade' => $gradeId,
                ':sessao' => $sessao,
            ]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO temp (sessao, tabela, id_item, carrinho, data, grade, valor_item, quantidade, tipagem)
             VALUES (:sessao, :tabela, :id_item, 0, CURRENT_DATE, :grade, :valor_item, :quantidade, :tipagem)'
        );
        $stmt->execute([
            ':sessao' => $sessao,
            ':tabela' => mb_substr($tipo, 0, 25),
            ':id_item' => $itemId,
            ':grade' => $gradeId,
            ':valor_item' => round($valor, 2),
            ':quantidade' => $quantidade,
            ':tipagem' => mb_substr($tipagem, 0, 35),
        ]);
    }

    /**
     * @return array{total: float, total_formatado: string, valor_produto: float}
     */
    public function calcularTotalGrade(string $sessao, int $produtoId): array
    {
        $produto = (new Produto())->buscarPorId($produtoId);
        if ($produto === null) {
            return ['total' => 0.0, 'total_formatado' => '0,00', 'valor_produto' => 0.0];
        }

        $pdo = Database::connection();
        $valorProduto = (float) ($produto['valor_venda'] ?? 0);
        $valorTotalDoItem = $valorProduto;

        $stmtVar = $pdo->prepare(
            "SELECT valor_item FROM temp WHERE sessao = :sessao AND carrinho = 0 AND tabela = 'Variação' ORDER BY id DESC LIMIT 1"
        );
        $stmtVar->execute([':sessao' => $sessao]);
        $rowVar = $stmtVar->fetch();
        if (is_array($rowVar) && $valorTotalDoItem <= 0) {
            $valorTotalDoItem = (float) ($rowVar['valor_item'] ?? 0);
        }

        $pdo->prepare(
            "UPDATE temp SET valor_item = :valor WHERE sessao = :sessao AND carrinho = 0 AND tipagem = 'Produto'"
        )->execute([
            ':valor' => round($valorTotalDoItem, 2),
            ':sessao' => $sessao,
        ]);

        $totalDosItens = $valorProduto;
        $stmtTemp = $pdo->prepare('SELECT valor_item, quantidade FROM temp WHERE sessao = :sessao AND carrinho = 0');
        $stmtTemp->execute([':sessao' => $sessao]);
        foreach ($stmtTemp->fetchAll() as $t) {
            $totalDosItens += ((float) ($t['valor_item'] ?? 0)) * max(1, (int) ($t['quantidade'] ?? 1));
        }

        $stmtMult = $pdo->prepare(
            "SELECT id FROM temp WHERE sessao = :sessao AND carrinho = 0 AND tipagem = 'Produto' AND tabela = 'Múltiplo' LIMIT 1"
        );
        $stmtMult->execute([':sessao' => $sessao]);
        if ($stmtMult->fetch() !== false) {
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
        $stmtGrades = $pdo->prepare(
            "SELECT id, nome_comprovante, texto, tipo_item
             FROM grades
             WHERE produto = :produto AND tipo_item <> 'Variação'
             ORDER BY id ASC"
        );
        $stmtGrades->execute([':produto' => $produtoId]);
        $grades = $stmtGrades->fetchAll();

        if ($grades === []) {
            return [];
        }

        $stmtItens = $pdo->prepare(
            "SELECT t.quantidade, COALESCE(ig.texto, '') AS texto
             FROM temp t
             INNER JOIN itens_grade ig ON ig.id = t.id_item
             WHERE t.carrinho = :carrinho AND t.grade = :grade
             ORDER BY t.id ASC"
        );

        $resultado = [];
        foreach ($grades as $g) {
            $gradeId = (int) ($g['id'] ?? 0);
            $stmtItens->execute([
                ':carrinho' => $carrinhoId,
                ':grade' => $gradeId,
            ]);
            $itens = $stmtItens->fetchAll();
            if ($itens === []) {
                continue;
            }

            $nomeComp = trim((string) ($g['nome_comprovante'] ?? ''));
            if ($nomeComp === '') {
                $nomeComp = trim((string) ($g['texto'] ?? 'Opções'));
            }

            $listaItens = [];
            foreach ($itens as $it) {
                $listaItens[] = [
                    'texto' => (string) ($it['texto'] ?? ''),
                    'quantidade' => max(1, (int) ($it['quantidade'] ?? 1)),
                ];
            }

            $resultado[] = [
                'nome_comprovante' => $nomeComp,
                'tipo_item' => (string) ($g['tipo_item'] ?? ''),
                'itens' => $listaItens,
            ];
        }

        return $resultado;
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
