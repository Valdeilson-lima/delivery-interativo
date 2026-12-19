<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

final class ContaReceber
{
    /**
     * Lista contas a receber filtradas por vencimento e status pago.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorPeriodo(string $dataInicial, string $dataFinal, string $statusPago = ''): array
    {
        $pdo = Database::connection();

        $where = ['r.data_venc >= :data_inicial', 'r.data_venc <= :data_final'];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusPago !== '') {
            $where[] = 'r.pago = :pago';
            $params[':pago'] = $statusPago;
        }

        $sql = "SELECT
                    r.*,
                    COALESCE(c.nome, 'Nenhum!') AS nome_cliente,
                    COALESCE(c.telefone, '') AS telefone_cliente,
                    COALESCE(ul.nome, 'Sem Referência!') AS nome_usuario_lanc,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM receber r
                LEFT JOIN clientes c ON c.id = r.pessoa
                LEFT JOIN usuarios ul ON ul.id = r.usuario_lanc
                LEFT JOIN usuarios ub ON ub.id = r.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY r.pago ASC, r.data_venc ASC, r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM receber WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array{
     *     descricao: string,
     *     valor: float,
     *     pessoa: int,
     *     data_venc: string,
     *     data_pgto: ?string,
     *     foto: string,
     *     usuario_id: int
     * } $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $dataPgto = $dados['data_pgto'] !== null && trim($dados['data_pgto']) !== '' ? trim($dados['data_pgto']) : null;
        $pago = $dataPgto !== null ? 'Sim' : 'Não';
        $usuarioBaixa = $dataPgto !== null ? $dados['usuario_id'] : 0;
        $frequencia = max(0, (int) ($dados['frequencia'] ?? 0));
        $formaPgto = mb_substr(trim((string) ($dados['forma_pgto'] ?? '')), 0, 35);
        $obs = mb_substr(trim((string) ($dados['obs'] ?? '')), 0, 255);
        $caixaId = $pago === 'Sim' ? (new Caixa())->buscarIdAbertoPorOperador((int) $dados['usuario_id']) : 0;

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO receber (
                    descricao, tipo, valor, subtotal, data_lanc, data_venc, data_pgto, hora,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    produto, quantidade, funcionario, frequencia, forma_pgto, obs, caixa, referencia
                ) VALUES (
                    :descricao, 'Conta', :valor, :subtotal, CURRENT_DATE, :data_venc, :data_pgto, CURRENT_TIME,
                    :usuario_lanc, :usuario_baixa, :foto, :pessoa, :pago,
                    0, 0, 0, :frequencia, :forma_pgto, :obs, :caixa, 'Conta'
                )"
            );
            $stmt->bindValue(':descricao', $dados['descricao']);
            $stmt->bindValue(':valor', $dados['valor']);
            $stmt->bindValue(':subtotal', $dados['valor']);
            $stmt->bindValue(':data_venc', $dados['data_venc']);
            $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':usuario_lanc', $dados['usuario_id'], PDO::PARAM_INT);
            $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
            $stmt->bindValue(':foto', $dados['foto']);
            $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
            $stmt->bindValue(':pago', $pago);
            $stmt->bindValue(':frequencia', $frequencia, PDO::PARAM_INT);
            $stmt->bindValue(':forma_pgto', $formaPgto);
            $stmt->bindValue(':obs', $obs);
            $stmt->bindValue(':caixa', $caixaId, PDO::PARAM_INT);
            $stmt->execute();
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE receber SET
                descricao = :descricao,
                valor = :valor,
                subtotal = :subtotal,
                data_venc = :data_venc,
                data_pgto = :data_pgto,
                pago = :pago,
                usuario_baixa = :usuario_baixa,
                foto = :foto,
                pessoa = :pessoa,
                frequencia = :frequencia,
                forma_pgto = :forma_pgto,
                obs = :obs
             WHERE id = :id'
        );
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':subtotal', $dados['valor']);
        $stmt->bindValue(':data_venc', $dados['data_venc']);
        $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':pago', $pago);
        $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
        $stmt->bindValue(':foto', $dados['foto']);
        $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
        $stmt->bindValue(':frequencia', $frequencia, PDO::PARAM_INT);
        $stmt->bindValue(':forma_pgto', $formaPgto);
        $stmt->bindValue(':obs', $obs);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * @param array<string, mixed> $extras
     */
    public function baixar(int $id, int $usuarioId, array $extras = []): void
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
            $stmtLock = $pdo->prepare('SELECT * FROM receber WHERE id = :id FOR UPDATE');
            $stmtLock->execute([':id' => $id]);
            $conta = $stmtLock->fetch();
            if (!is_array($conta)) {
                if ($iniciouTransacao) {
                    $pdo->rollBack();
                }
                return;
            }

            $caixaId = (new Caixa())->buscarIdAbertoPorOperador($usuarioId);
            $valorBase = (float) ($extras['valor'] ?? $conta['valor'] ?? 0);
            $multa = max(0.0, (float) ($extras['multa'] ?? 0));
            $juros = max(0.0, (float) ($extras['juros'] ?? 0));
            $desconto = max(0.0, (float) ($extras['desconto'] ?? 0));
            $formaPgto = trim((string) ($extras['forma_pgto'] ?? $conta['forma_pgto'] ?? ''));

            $taxa = isset($extras['taxa']) ? max(0.0, (float) $extras['taxa']) : 0.0;
            if (!isset($extras['taxa']) && $formaPgto !== '') {
                $fpRow = (new FormaPgto())->buscarPorNome($formaPgto);
                if ($fpRow !== null && (float) ($fpRow['taxa'] ?? 0) > 0) {
                    $taxa = round(($valorBase * (float) $fpRow['taxa']) / 100, 2);
                }
            }

            $subtotal = round(max(0.0, $valorBase + $multa + $juros + $taxa - $desconto), 2);
            $dataPgto = trim((string) ($extras['data_pgto'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPgto)) {
                $dataPgto = date('Y-m-d');
            }
            $stmt = $pdo->prepare(
                "UPDATE receber
                 SET pago = 'Sim',
                     usuario_baixa = :usuario_baixa,
                     data_pgto = :data_pgto,
                     hora = CURRENT_TIME,
                     caixa = :caixa,
                     forma_pgto = :forma_pgto,
                     multa = :multa,
                     juros = :juros,
                     desconto = :desconto,
                     taxa = :taxa,
                     subtotal = :subtotal
                 WHERE id = :id"
            );
            $stmt->execute([
                ':usuario_baixa' => $usuarioId,
                ':data_pgto' => $dataPgto,
                ':caixa' => $caixaId,
                ':forma_pgto' => mb_substr($formaPgto, 0, 35),
                ':multa' => round($multa, 2),
                ':juros' => round($juros, 2),
                ':desconto' => round($desconto, 2),
                ':taxa' => round($taxa, 2),
                ':subtotal' => $subtotal,
                ':id' => $id,
            ]);

            // Gera próxima parcela recorrente quando possui frequência > 0 (Módulo 18)
            $diasFreq = (int) ($conta['frequencia'] ?? 0);
            if ($diasFreq > 0 && (string) ($conta['pago'] ?? 'Não') !== 'Sim') {
                $proxVenc = Frequencia::calcularProximoVencimento((string) ($conta['data_venc'] ?? date('Y-m-d')), $diasFreq);
                $insProx = $pdo->prepare(
                    "INSERT INTO receber (
                        descricao, tipo, valor, subtotal, data_lanc, data_venc,
                        usuario_lanc, usuario_baixa, foto, pessoa, pago,
                        produto, quantidade, funcionario, frequencia, forma_pgto, obs, referencia
                     ) VALUES (
                        :descricao, :tipo, :valor, :subtotal, CURRENT_DATE, :data_venc,
                        :usuario_lanc, 0, :foto, :pessoa, 'Não',
                        0, 0, 0, :frequencia, :forma_pgto, :obs, :referencia
                     )"
                );
                $insProx->execute([
                    ':descricao' => (string) ($conta['descricao'] ?? ''),
                    ':tipo' => (string) ($conta['tipo'] ?? 'Conta'),
                    ':valor' => round((float) ($conta['valor'] ?? 0), 2),
                    ':subtotal' => round((float) ($conta['valor'] ?? 0), 2),
                    ':data_venc' => $proxVenc,
                    ':usuario_lanc' => $usuarioId,
                    ':foto' => (string) ($conta['foto'] ?? 'sem-foto.jpg'),
                    ':pessoa' => (int) ($conta['pessoa'] ?? 0),
                    ':frequencia' => $diasFreq,
                    ':forma_pgto' => (string) ($conta['forma_pgto'] ?? ''),
                    ':obs' => (string) ($conta['obs'] ?? ''),
                    ':referencia' => (string) ($conta['referencia'] ?? 'Conta'),
                ]);
            }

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
     * Registra entrada financeira em receber ao concluir/baixar um pedido (Delivery, Retirar, Balcão) (Módulo 18).
     *
     * @param array{
     *     descricao: string,
     *     cliente: int,
     *     valor: float,
     *     forma_pgto: string,
     *     referencia: string,
     *     usuario_id: int,
     *     id_ref?: int,
     *     caixa?: int
     * } $dados
     */
    public function registrarRecebimentoVenda(array $dados): void
    {
        $valor = round(max(0.0, (float) ($dados['valor'] ?? 0)), 2);
        if ($valor <= 0) {
            return;
        }

        $usuarioId = max(0, (int) ($dados['usuario_id'] ?? 0));
        $caixaId = isset($dados['caixa']) ? max(0, (int) $dados['caixa']) : ($usuarioId > 0 ? (new Caixa())->buscarIdAbertoPorOperador($usuarioId) : 0);
        $idRef = max(0, (int) ($dados['id_ref'] ?? 0));
        $referencia = mb_substr(trim((string) ($dados['referencia'] ?? 'Venda')), 0, 35);

        $pdo = Database::connection();
        if ($idRef > 0) {
            $stmtDup = $pdo->prepare(
                "SELECT id FROM receber WHERE id_ref = :id_ref AND referencia IN ('Delivery', 'Retirar', 'Balcão', 'Consumir Local', 'Venda', :referencia) LIMIT 1"
            );
            $stmtDup->execute([
                ':id_ref' => $idRef,
                ':referencia' => $referencia,
            ]);
            if ($stmtDup->fetch() !== false) {
                return;
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO receber (
                descricao, tipo, valor, subtotal, data_lanc, data_venc, data_pgto, hora,
                usuario_lanc, usuario_baixa, foto, pessoa, pago,
                forma_pgto, referencia, id_ref, caixa
             ) VALUES (
                :descricao, :tipo, :valor, :subtotal, CURRENT_DATE, CURRENT_DATE, CURRENT_DATE, CURRENT_TIME,
                :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', :pessoa, 'Sim',
                :forma_pgto, :referencia, :id_ref, :caixa
             )"
        );
        $stmt->execute([
            ':descricao' => mb_substr(trim((string) ($dados['descricao'] ?? 'Venda')), 0, 100),
            ':tipo' => mb_substr($referencia, 0, 30),
            ':valor' => $valor,
            ':subtotal' => $valor,
            ':usuario_lanc' => $usuarioId,
            ':usuario_baixa' => $usuarioId,
            ':pessoa' => max(0, (int) ($dados['cliente'] ?? 0)),
            ':forma_pgto' => mb_substr(trim((string) ($dados['forma_pgto'] ?? '')), 0, 35),
            ':referencia' => $referencia,
            ':id_ref' => $idRef,
            ':caixa' => $caixaId,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaRecibo(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                r.*,
                COALESCE(c.nome, 'Sem Cliente') AS nome_cliente,
                COALESCE(fp.nome, NULLIF(r.forma_pgto, ''), '') AS nome_forma_pgto
             FROM receber r
             LEFT JOIN clientes c ON c.id = r.pessoa
             LEFT JOIN formas_pgto fp ON (CAST(fp.id AS TEXT) = r.forma_pgto OR LOWER(fp.nome) = LOWER(r.forma_pgto))
             WHERE r.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function excluir(int $id): ?array
    {
        $conta = $this->buscarPorId($id);
        if ($conta === null) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM receber WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $conta;
    }

    public function contarVencendoHojePendentes(): int
    {
        $pdo = Database::connection();
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM receber WHERE data_venc = CURRENT_DATE AND pago <> 'Sim'"
        )->fetchColumn();
    }

    public function totalRecebidoNoDia(): float
    {
        $pdo = Database::connection();
        return (float) $pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN subtotal > 0 THEN subtotal ELSE valor END), 0)
             FROM receber
             WHERE data_pgto = CURRENT_DATE
               AND pago = 'Sim'
               AND COALESCE(id_ref, 0) = 0"
        )->fetchColumn();
    }

    public function totalRecebidoPorTipoNoPeriodo(string $tipo, string $dataInicial, string $dataFinal): float
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0)
             FROM receber
             WHERE data_pgto >= :data_inicial
               AND data_pgto <= :data_final
               AND tipo = :tipo
               AND pago = 'Sim'"
        );
        $stmt->execute([
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
            ':tipo' => $tipo,
        ]);

        return (float) $stmt->fetchColumn();
    }

    /**
     * Lista contas a receber para o relatório de contas.
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaRelatorio(
        string $dataInicial,
        string $dataFinal,
        string $pago = '',
        string $campoBusca = 'data_venc'
    ): array {
        $pdo = Database::connection();
        $coluna = $campoBusca === 'data_pgto' ? 'data_pgto' : 'data_venc';

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final"];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago !== '') {
            $where[] = 'pago = :pago';
            $params[':pago'] = $pago;
        }

        $sql = 'SELECT * FROM receber WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return list<float>
     */
    public function totaisRecebidosMensaisPorAno(int $ano): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT EXTRACT(MONTH FROM data_pgto)::int AS mes,
                    COALESCE(SUM(CASE WHEN subtotal > 0 THEN subtotal ELSE valor END), 0) AS total
             FROM receber
             WHERE pago = 'Sim'
               AND data_pgto >= :inicio
               AND data_pgto <= :fim
             GROUP BY mes"
        );
        $stmt->execute([
            ':inicio' => sprintf('%04d-01-01', $ano),
            ':fim' => sprintf('%04d-12-31', $ano),
        ]);

        $totais = array_fill(0, 12, 0.0);
        foreach ($stmt->fetchAll() as $row) {
            $mes = (int) ($row['mes'] ?? 0);
            if ($mes >= 1 && $mes <= 12) {
                $totais[$mes - 1] = (float) ($row['total'] ?? 0);
            }
        }

        return $totais;
    }

    /**
     * Lista recebimentos para o Relatório Financeiro (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarFinanceiroRelatorio(
        string $dataInicial,
        string $dataFinal,
        string $campoData = 'data_venc',
        string $referencia = '',
        string $pago = ''
    ): array {
        $pdo = Database::connection();
        $coluna = match ($campoData) {
            'data_lanc' => 'r.data_lanc',
            'data_pgto' => 'r.data_pgto',
            default => 'r.data_venc',
        };

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final"];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago === 'Sim' || $pago === 'Não') {
            $where[] = 'r.pago = :pago';
            $params[':pago'] = $pago;
        }
        if ($referencia !== '') {
            if ($referencia === 'Delivery') {
                $where[] = "(r.referencia IN ('Delivery', 'Retirar', 'Consumir Local') OR r.tipo IN ('Delivery', 'Retirar', 'Consumir Local'))";
            } else {
                $where[] = '(r.referencia = :ref OR r.tipo = :ref)';
                $params[':ref'] = $referencia;
            }
        }

        $sql = "SELECT
                    r.*,
                    COALESCE(c.nome, 'Sem Cliente') AS nome_pessoa,
                    COALESCE(ub.nome, 'Pendente') AS nome_usuario_baixa
                FROM receber r
                LEFT JOIN clientes c ON c.id = r.pessoa
                LEFT JOIN usuarios ub ON ub.id = r.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$coluna} ASC, r.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Agrupa recebimentos por cliente para o Relatório Sintético de Recebimentos (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarSinteticoRecebimentos(
        string $dataInicial,
        string $dataFinal,
        string $campoData = 'data_venc',
        string $pago = ''
    ): array {
        $pdo = Database::connection();
        $coluna = match ($campoData) {
            'data_lanc' => 'r.data_lanc',
            'data_pgto' => 'r.data_pgto',
            default => 'r.data_venc',
        };

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final", 'r.pessoa > 0'];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago === 'Sim' || $pago === 'Não') {
            $where[] = 'r.pago = :pago';
            $params[':pago'] = $pago;
        }

        $sql = "SELECT
                    c.id,
                    c.nome,
                    COALESCE(c.telefone, '') AS telefone,
                    COUNT(r.id) AS qtd_contas,
                    COALESCE(SUM(CASE WHEN r.pago = 'Sim' AND r.subtotal > 0 THEN r.subtotal ELSE r.valor END), 0) AS total_valor,
                    COALESCE(SUM(CASE WHEN r.pago = 'Sim' THEN (CASE WHEN r.subtotal > 0 THEN r.subtotal ELSE r.valor END) ELSE 0 END), 0) AS total_pagas,
                    COALESCE(SUM(CASE WHEN r.pago <> 'Sim' THEN r.valor ELSE 0 END), 0) AS total_pendentes
                FROM receber r
                INNER JOIN clientes c ON c.id = r.pessoa
                WHERE " . implode(' AND ', $where) . "
                GROUP BY c.id, c.nome, c.telefone
                ORDER BY total_valor DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Lista clientes inadimplentes com contas vencidas e não pagas (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarClientesInadimplentes(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT
                c.id,
                c.nome,
                COALESCE(c.email, '') AS email,
                COALESCE(c.telefone, '') AS telefone,
                COUNT(r.id) AS qtd_contas,
                COALESCE(SUM(r.valor), 0) AS total_debito
             FROM receber r
             INNER JOIN clientes c ON c.id = r.pessoa
             WHERE r.data_venc < CURRENT_DATE AND r.pago <> 'Sim'
             GROUP BY c.id, c.nome, c.email, c.telefone
             HAVING COALESCE(SUM(r.valor), 0) > 0
             ORDER BY total_debito DESC"
        )->fetchAll();
    }
}
