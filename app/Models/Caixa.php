<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class Caixa
{
    /**
     * Retorna o caixa aberto do operador (data_fechamento IS NULL) ou null.
     *
     * @return array<string, mixed>|null
     */
    public function buscarAbertoPorOperador(int $operadorId): ?array
    {
        if ($operadorId <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM caixas
             WHERE operador = :operador AND data_fechamento IS NULL
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([':operador' => $operadorId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function buscarIdAbertoPorOperador(int $operadorId): int
    {
        $caixa = $this->buscarAbertoPorOperador($operadorId);

        return $caixa !== null ? (int) ($caixa['id'] ?? 0) : 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                c.*,
                COALESCE(op.nome, '') AS nome_operador,
                COALESCE(ua.nome, '') AS nome_usuario_abertura,
                COALESCE(uf.nome, '') AS nome_usuario_fechamento
             FROM caixas c
             LEFT JOIN usuarios op ON op.id = c.operador
             LEFT JOIN usuarios ua ON ua.id = c.usuario_abertura
             LEFT JOIN usuarios uf ON uf.id = c.usuario_fechamento
             WHERE c.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function obterUltimoValorFechamento(): float
    {
        $pdo = Database::connection();
        $val = $pdo->query(
            'SELECT valor_fechamento FROM caixas WHERE valor_fechamento IS NOT NULL ORDER BY id DESC LIMIT 1'
        )->fetchColumn();

        return $val !== false ? round((float) $val, 2) : 0.0;
    }

    /**
     * Lista caixas por período e operador opcional, enriquecidos com totais de entradas, saídas, sangrias e saldo.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorPeriodo(string $dataInicial, string $dataFinal, int $operadorId = 0): array
    {
        $pdo = Database::connection();
        $where = ['c.data_abertura >= :data_inicial', 'c.data_abertura <= :data_final'];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($operadorId > 0) {
            $where[] = 'c.operador = :operador';
            $params[':operador'] = $operadorId;
        }

        $sql = "SELECT
                    c.*,
                    COALESCE(op.nome, '') AS nome_operador,
                    COALESCE(ua.nome, '') AS nome_usuario_abertura,
                    COALESCE(uf.nome, '') AS nome_usuario_fechamento
                FROM caixas c
                LEFT JOIN usuarios op ON op.id = c.operador
                LEFT JOIN usuarios ua ON ua.id = c.usuario_abertura
                LEFT JOIN usuarios uf ON uf.id = c.usuario_fechamento
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $totais = $this->calcularTotaisCaixa($row);
            $row['total_recebido'] = $totais['total_recebido'];
            $row['total_recebido_dinheiro'] = $totais['total_recebido_dinheiro'];
            $row['total_saidas'] = $totais['total_saidas'];
            $row['total_sangrias'] = $totais['total_sangrias'];
            $row['total_caixa'] = $totais['total_caixa'];
            $row['total_caixa_dinheiro'] = $totais['total_caixa_dinheiro'];
        }
        unset($row);

        return $rows;
    }

    /**
     * @param array<string, mixed> $caixa
     * @return array{total_recebido: float, total_recebido_dinheiro: float, total_saidas: float, total_sangrias: float, total_caixa: float, total_caixa_dinheiro: float}
     */
    public function calcularTotaisCaixa(array $caixa): array
    {
        $pdo = Database::connection();
        $caixaId = (int) ($caixa['id'] ?? 0);
        $valorAbertura = (float) ($caixa['valor_abertura'] ?? 0);

        $stmtRec = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN r.subtotal > 0 THEN r.subtotal ELSE r.valor END), 0) AS total_geral,
                COALESCE(SUM(CASE WHEN r.subtotal > 0 THEN r.subtotal ELSE r.valor END) FILTER (
                    WHERE LOWER(COALESCE(
                        (SELECT fp.nome FROM formas_pgto fp WHERE CAST(fp.id AS TEXT) = r.forma_pgto OR LOWER(fp.nome) = LOWER(r.forma_pgto) LIMIT 1),
                        r.forma_pgto,
                        ''
                    )) LIKE '%dinheiro%'
                ), 0) AS total_dinheiro
             FROM receber r
             WHERE r.caixa = :caixa
               AND r.pago = 'Sim'"
        );
        $stmtRec->execute([':caixa' => $caixaId]);
        $recRow = $stmtRec->fetch() ?: [];
        $totalRecebido = round((float) ($recRow['total_geral'] ?? 0), 2);
        $totalRecebidoDinheiro = round((float) ($recRow['total_dinheiro'] ?? 0), 2);

        $stmtPag = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN subtotal > 0 THEN subtotal ELSE valor END), 0)
             FROM pagar
             WHERE caixa = :caixa
               AND pago = 'Sim'"
        );
        $stmtPag->execute([':caixa' => $caixaId]);
        $totalSaidas = round((float) $stmtPag->fetchColumn(), 2);

        $stmtSan = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM sangrias WHERE caixa = :caixa');
        $stmtSan->execute([':caixa' => $caixaId]);
        $totalSangrias = round((float) $stmtSan->fetchColumn(), 2);

        $totalCaixa = round($totalRecebido - $totalSaidas + $valorAbertura - $totalSangrias, 2);
        $totalCaixaDinheiro = round($totalRecebidoDinheiro - $totalSaidas + $valorAbertura - $totalSangrias, 2);

        return [
            'total_recebido' => $totalRecebido,
            'total_recebido_dinheiro' => $totalRecebidoDinheiro,
            'total_saidas' => $totalSaidas,
            'total_sangrias' => $totalSangrias,
            'total_caixa' => $totalCaixa,
            'total_caixa_dinheiro' => $totalCaixaDinheiro,
        ];
    }

    public function salvar(
        int $id,
        int $operador,
        float $valorAbertura,
        string $dataAbertura,
        string $obs,
        int $usuarioAbertura
    ): int {
        $pdo = Database::connection();
        $obsLimpo = mb_substr(trim($obs), 0, 255);

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO caixas (operador, data_abertura, valor_abertura, usuario_abertura, obs)
                 VALUES (:operador, :data_abertura, :valor_abertura, :usuario_abertura, :obs)
                 RETURNING id'
            );
            $stmt->execute([
                ':operador' => $operador,
                ':data_abertura' => $dataAbertura,
                ':valor_abertura' => round($valorAbertura, 2),
                ':usuario_abertura' => $usuarioAbertura,
                ':obs' => $obsLimpo,
            ]);

            return (int) $stmt->fetchColumn();
        }

        $stmt = $pdo->prepare(
            'UPDATE caixas
             SET operador = :operador,
                 data_abertura = :data_abertura,
                 valor_abertura = :valor_abertura,
                 obs = :obs
             WHERE id = :id'
        );
        $stmt->execute([
            ':operador' => $operador,
            ':data_abertura' => $dataAbertura,
            ':valor_abertura' => round($valorAbertura, 2),
            ':obs' => $obsLimpo,
            ':id' => $id,
        ]);

        return $id;
    }

    public function fechar(int $id, float $valorFechamento, int $usuarioFechamento): bool
    {
        if ($id <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            $stmtLock = $pdo->prepare(
                'SELECT id, valor_abertura, data_fechamento
                 FROM caixas
                 WHERE id = :id
                 FOR UPDATE'
            );
            $stmtLock->execute([':id' => $id]);
            $caixa = $stmtLock->fetch();
            if (!is_array($caixa) || !empty($caixa['data_fechamento'])) {
                if ($iniciouTransacao) {
                    $pdo->rollBack();
                }
                return false;
            }

            $totais = $this->calcularTotaisCaixa($caixa);
            $esperado = $totais['total_caixa_dinheiro'];
            $quebra = round($valorFechamento - $esperado, 2);

            $stmt = $pdo->prepare(
                'UPDATE caixas
                 SET data_fechamento = CURRENT_DATE,
                     valor_fechamento = :valor_fechamento,
                     quebra = :quebra,
                     usuario_fechamento = :usuario_fechamento,
                     sangrias = :sangrias
                 WHERE id = :id AND data_fechamento IS NULL'
            );
            $stmt->execute([
                ':valor_fechamento' => round($valorFechamento, 2),
                ':quebra' => $quebra,
                ':usuario_fechamento' => $usuarioFechamento,
                ':sangrias' => $totais['total_sangrias'],
                ':id' => $id,
            ]);

            if ($iniciouTransacao) {
                $pdo->commit();
            }

            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function registrarSangria(int $caixaId, float $valor, int $usuarioId, int $feitoPorId): bool
    {
        if ($caixaId <= 0 || $valor <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            $stmtLock = $pdo->prepare('SELECT id, data_fechamento FROM caixas WHERE id = :id FOR UPDATE');
            $stmtLock->execute([':id' => $caixaId]);
            $caixa = $stmtLock->fetch();
            if (!is_array($caixa) || !empty($caixa['data_fechamento'])) {
                if ($iniciouTransacao) {
                    $pdo->rollBack();
                }
                return false;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO sangrias (usuario, valor, data, hora, caixa, feito_por)
                 VALUES (:usuario, :valor, CURRENT_DATE, CURRENT_TIME, :caixa, :feito_por)'
            );
            $stmt->execute([
                ':usuario' => $usuarioId,
                ':valor' => round($valor, 2),
                ':caixa' => $caixaId,
                ':feito_por' => $feitoPorId > 0 ? $feitoPorId : $usuarioId,
            ]);

            if ($iniciouTransacao) {
                $pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            $pdo->prepare('UPDATE receber SET caixa = 0 WHERE caixa = :id')->execute([':id' => $id]);
            $pdo->prepare('UPDATE pagar SET caixa = 0 WHERE caixa = :id')->execute([':id' => $id]);
            $pdo->prepare('UPDATE vendas SET caixa = 0 WHERE caixa = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM sangrias WHERE caixa = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM caixas WHERE id = :id')->execute([':id' => $id]);

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Retorna entradas, saídas, sangrias e resumos por forma de pagamento para o relatório de Detalhamento de Caixa.
     *
     * @return array<string, mixed>|null
     */
    public function obterDetalhamento(int $caixaId): ?array
    {
        $caixa = $this->buscarPorId($caixaId);
        if ($caixa === null) {
            return null;
        }

        $pdo = Database::connection();

        $stmtEnt = $pdo->prepare(
            "SELECT
                r.*,
                COALESCE(c.nome, 'Sem Cliente') AS nome_cliente,
                COALESCE(
                    (SELECT fp.nome FROM formas_pgto fp WHERE CAST(fp.id AS TEXT) = r.forma_pgto OR LOWER(fp.nome) = LOWER(r.forma_pgto) LIMIT 1),
                    NULLIF(r.forma_pgto, ''),
                    'Não Informada'
                ) AS nome_forma_pgto
             FROM receber r
             LEFT JOIN clientes c ON c.id = r.pessoa
             WHERE r.caixa = :caixa AND r.pago = 'Sim'
             ORDER BY r.id ASC"
        );
        $stmtEnt->execute([':caixa' => $caixaId]);
        $entradas = $stmtEnt->fetchAll();

        $stmtSai = $pdo->prepare(
            "SELECT
                p.*,
                COALESCE(NULLIF(f.nome, ''), NULLIF(u.nome, ''), 'Sem Pessoa') AS nome_pessoa,
                COALESCE(
                    (SELECT fp.nome FROM formas_pgto fp WHERE CAST(fp.id AS TEXT) = p.forma_pgto OR LOWER(fp.nome) = LOWER(p.forma_pgto) LIMIT 1),
                    NULLIF(p.forma_pgto, ''),
                    'Não Informada'
                ) AS nome_forma_pgto
             FROM pagar p
             LEFT JOIN fornecedores f ON f.id = p.pessoa
             LEFT JOIN usuarios u ON u.id = p.funcionario
             WHERE p.caixa = :caixa AND p.pago = 'Sim'
             ORDER BY p.id ASC"
        );
        $stmtSai->execute([':caixa' => $caixaId]);
        $saidas = $stmtSai->fetchAll();

        $stmtSan = $pdo->prepare(
            "SELECT
                s.*,
                COALESCE(u.nome, '') AS nome_usuario,
                COALESCE(uf.nome, COALESCE(u.nome, '')) AS nome_feito_por
             FROM sangrias s
             LEFT JOIN usuarios u ON u.id = s.usuario
             LEFT JOIN usuarios uf ON uf.id = s.feito_por
             WHERE s.caixa = :caixa
             ORDER BY s.id ASC"
        );
        $stmtSan->execute([':caixa' => $caixaId]);
        $sangrias = $stmtSan->fetchAll();

        $resumoEntradasPgto = [];
        $totalEntradas = 0.0;
        foreach ($entradas as $e) {
            $val = (float) (($e['subtotal'] ?? 0) > 0 ? $e['subtotal'] : ($e['valor'] ?? 0));
            $totalEntradas += $val;
            $fpNome = (string) ($e['nome_forma_pgto'] ?? 'Não Informada');
            $resumoEntradasPgto[$fpNome] = ($resumoEntradasPgto[$fpNome] ?? 0.0) + $val;
        }

        $resumoSaidasPgto = [];
        $totalSaidas = 0.0;
        foreach ($saidas as $s) {
            $val = (float) (($s['subtotal'] ?? 0) > 0 ? $s['subtotal'] : ($s['valor'] ?? 0));
            $totalSaidas += $val;
            $fpNome = (string) ($s['nome_forma_pgto'] ?? 'Não Informada');
            $resumoSaidasPgto[$fpNome] = ($resumoSaidasPgto[$fpNome] ?? 0.0) + $val;
        }

        $totalSangrias = 0.0;
        foreach ($sangrias as $san) {
            $totalSangrias += (float) ($san['valor'] ?? 0);
        }

        $valorAbertura = (float) ($caixa['valor_abertura'] ?? 0);
        $valorFinal = round($totalEntradas - $totalSaidas + $valorAbertura - $totalSangrias, 2);

        return [
            'caixa' => $caixa,
            'entradas' => $entradas,
            'saidas' => $saidas,
            'sangrias' => $sangrias,
            'resumo_entradas_pgto' => $resumoEntradasPgto,
            'resumo_saidas_pgto' => $resumoSaidasPgto,
            'total_entradas' => round($totalEntradas, 2),
            'total_saidas' => round($totalSaidas, 2),
            'total_sangrias' => round($totalSangrias, 2),
            'valor_final' => $valorFinal,
        ];
    }
}
