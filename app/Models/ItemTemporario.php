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

    public function limparPendentes(string $sessao): void
    {
        if ($sessao === '') {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM temp WHERE carrinho = 0 AND sessao = :sessao');
        $stmt->execute([':sessao' => $sessao]);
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
            "SELECT COALESCE(SUM(ac.valor), 0)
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
            $row['valor'] = (float) ($row['valor'] ?? 0);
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

        return (float) ($row['valor'] ?? 0);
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
