<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class Venda
{
    /**
     * Lista pedidos iniciados hoje para o sino de notificações no topo do painel.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPedidosIniciadosHoje(int $limite = 6): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                v.id,
                v.cliente,
                v.valor,
                COALESCE(c.nome, 'Nenhum!') AS nome_cliente
             FROM vendas v
             LEFT JOIN clientes c ON c.id = v.cliente
             WHERE v.data = CURRENT_DATE AND v.status = 'Iniciado'
             ORDER BY v.id DESC
             LIMIT :limite"
        );
        $stmt->bindValue(':limite', max(1, $limite), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function contarPedidosIniciadosHoje(): int
    {
        $pdo = Database::connection();
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM vendas WHERE data = CURRENT_DATE AND status = 'Iniciado'"
        )->fetchColumn();
    }

    /**
     * Contadores e ID do último pedido ativo de hoje para a tela de Pedidos.
     *
     * @return array{total_pedidos: int, total_ini: int, total_ace: int, total_prep: int, total_ent: int, id_ult_pedido: int}
     */
    public function resumoPedidosHoje(): array
    {
        $pdo = Database::connection();

        $row = $pdo->query(
            "SELECT
                COUNT(*) FILTER (WHERE status = 'Iniciado') AS total_ini,
                COUNT(*) FILTER (WHERE status = 'Aceito') AS total_ace,
                COUNT(*) FILTER (WHERE status = 'Preparando') AS total_prep,
                COUNT(*) FILTER (WHERE status = 'Entrega') AS total_ent,
                COUNT(*) AS total_pedidos,
                COALESCE(MAX(id), 0) AS id_ult_pedido
             FROM vendas
             WHERE status NOT IN ('Finalizado', 'Cancelado')"
        )->fetch();

        return [
            'total_pedidos' => (int) ($row['total_pedidos'] ?? 0),
            'total_ini' => (int) ($row['total_ini'] ?? 0),
            'total_ace' => (int) ($row['total_ace'] ?? 0),
            'total_prep' => (int) ($row['total_prep'] ?? 0),
            'total_ent' => (int) ($row['total_ent'] ?? 0),
            'id_ult_pedido' => (int) ($row['id_ult_pedido'] ?? 0),
        ];
    }

    /**
     * Lista os pedidos em andamento de hoje (Iniciado, Preparando, Entrega).
     *
     * @return list<array<string, mixed>>
     */
    public function listarPedidosHoje(string $statusFiltro = ''): array
    {
        $pdo = Database::connection();

        $where = [
            "v.status <> 'Finalizado'",
            "v.status <> 'Cancelado'",
        ];
        $params = [];

        if ($statusFiltro !== '') {
            $where[] = 'v.status = :status';
            $params[':status'] = $statusFiltro;
        }

        $sql = "SELECT
                    v.*,
                    COALESCE(
                        NULLIF(c.nome, ''),
                        CASE WHEN NULLIF(TRIM(COALESCE(v.mesa, '')), '') IS NOT NULL AND TRIM(v.mesa) <> '0' THEN 'Mesa: ' || TRIM(v.mesa) ELSE NULL END,
                        NULLIF(TRIM(COALESCE(v.nome_cliente, '')), ''),
                        'Nenhum!'
                    ) AS nome_cliente,
                    COALESCE(c.telefone, '') AS telefone_cliente,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM vendas v
                LEFT JOIN clientes c ON c.id = v.cliente
                LEFT JOIN usuarios ub ON ub.id = v.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY v.hora ASC, v.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Lista vendas pagas por período e status (tela Financeiro -> Vendas / Pedidos).
     *
     * @return list<array<string, mixed>>
     */
    public function listarVendasPeriodo(string $dataInicial, string $dataFinal, string $statusFiltro = ''): array
    {
        $pdo = Database::connection();

        $where = [
            'v.data >= :data_inicial',
            'v.data <= :data_final',
            "v.pago = 'Sim'",
        ];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusFiltro !== '') {
            $where[] = 'v.status = :status';
            $params[':status'] = $statusFiltro;
        }

        $sql = "SELECT
                    v.*,
                    COALESCE(
                        NULLIF(c.nome, ''),
                        CASE WHEN NULLIF(TRIM(COALESCE(v.mesa, '')), '') IS NOT NULL AND TRIM(v.mesa) <> '0' THEN 'Mesa: ' || TRIM(v.mesa) ELSE NULL END,
                        NULLIF(TRIM(COALESCE(v.nome_cliente, '')), ''),
                        'Nenhum!'
                    ) AS nome_cliente,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM vendas v
                LEFT JOIN clientes c ON c.id = v.cliente
                LEFT JOIN usuarios ub ON ub.id = v.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY v.data ASC, v.hora DESC, v.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function baixar(int $id, int $usuarioId, ?string $tipoPgto = null): void
    {
        $pdo = Database::connection();
        $caixaId = $usuarioId > 0 ? (new Caixa())->buscarIdAbertoPorOperador($usuarioId) : 0;
        if ($tipoPgto !== null && trim($tipoPgto) !== '') {
            $stmt = $pdo->prepare(
                "UPDATE vendas
                 SET pago = 'Sim',
                     usuario_baixa = :usuario_baixa,
                     tipo_pgto = :tipo_pgto,
                     caixa = CASE WHEN :caixa > 0 THEN :caixa ELSE caixa END
                 WHERE id = :id"
            );
            $stmt->execute([
                ':usuario_baixa' => $usuarioId,
                ':tipo_pgto' => trim($tipoPgto),
                ':caixa' => $caixaId,
                ':id' => $id,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            "UPDATE vendas
             SET pago = 'Sim',
                 usuario_baixa = :usuario_baixa,
                 caixa = CASE WHEN :caixa > 0 THEN :caixa ELSE caixa END
             WHERE id = :id"
        );
        $stmt->execute([
            ':usuario_baixa' => $usuarioId,
            ':caixa' => $caixaId,
            ':id' => $id,
        ]);
    }

    public function mudarStatus(int $id, string $acao, int $usuarioId = 0): void
    {
        $statusPermitidos = ['Iniciado', 'Aceito', 'Preparando', 'Entrega', 'Finalizado', 'Cancelado'];
        if (!in_array($acao, $statusPermitidos, true)) {
            return;
        }

        $pdo = Database::connection();
        if ($acao === 'Finalizado') {
            $caixaId = $usuarioId > 0 ? (new Caixa())->buscarIdAbertoPorOperador($usuarioId) : 0;
            $stmt = $pdo->prepare(
                "UPDATE vendas
                 SET status = :status,
                     pago = 'Sim',
                     usuario_baixa = CASE WHEN :usuario_baixa > 0 THEN :usuario_baixa ELSE usuario_baixa END,
                     caixa = CASE WHEN :caixa > 0 THEN :caixa ELSE caixa END
                 WHERE id = :id"
            );
            $stmt->execute([
                ':status' => $acao,
                ':usuario_baixa' => $usuarioId,
                ':caixa' => $caixaId,
                ':id' => $id,
            ]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE vendas SET status = :status WHERE id = :id');
        $stmt->execute([
            ':status' => $acao,
            ':id' => $id,
        ]);
    }

    public function aplicarDesconto(int $id, float $desconto): bool
    {
        if ($id <= 0 || $desconto < 0) {
            return false;
        }

        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            $stmtSel = $pdo->prepare('SELECT valor, cupom, pago FROM vendas WHERE id = :id FOR UPDATE');
            $stmtSel->execute([':id' => $id]);
            $row = $stmtSel->fetch();
            if (!is_array($row) || (string) ($row['pago'] ?? 'Não') === 'Sim') {
                if ($iniciouTransacao) {
                    $pdo->rollBack();
                }
                return false;
            }

            $valorBruto = round((float) ($row['valor'] ?? 0) + (float) ($row['cupom'] ?? 0), 2);
            $descontoAplicado = min($valorBruto, round($desconto, 2));
            $novoValor = max(0.0, round($valorBruto - $descontoAplicado, 2));

            $stmt = $pdo->prepare('UPDATE vendas SET cupom = :cupom, valor = :valor WHERE id = :id');
            $stmt->execute([
                ':cupom' => $descontoAplicado,
                ':valor' => $novoValor,
                ':id' => $id,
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

    public function ajustarValor(int $id, float $delta): void
    {
        if ($id <= 0 || abs($delta) < 0.0001) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE vendas SET valor = GREATEST(0, ROUND(valor + :delta, 2)) WHERE id = :id');
        $stmt->execute([
            ':delta' => round($delta, 2),
            ':id' => $id,
        ]);
    }

    public function marcarPagoPix(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE vendas SET pago = 'Sim', tipo_pgto = 'Pix' WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    public function cancelar(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE vendas SET status = 'Cancelado' WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            // Devolve estoque dos itens do pedido ao cancelar/excluir (Módulo 10)
            $stmtItens = $pdo->prepare('SELECT produto, quantidade FROM carrinho WHERE pedido = :pedido AND produto > 0');
            $stmtItens->execute([':pedido' => $id]);
            foreach ($stmtItens->fetchAll() as $item) {
                $prodId = (int) ($item['produto'] ?? 0);
                $qtd = max(1, (int) ($item['quantidade'] ?? 1));
                if ($prodId > 0) {
                    $upd = $pdo->prepare("UPDATE produtos SET estoque = estoque + :qtd WHERE id = :id AND tem_estoque = 'Sim'");
                    $upd->execute([':qtd' => $qtd, ':id' => $prodId]);
                }
            }

            $stmtDelRec = $pdo->prepare(
                "DELETE FROM receber WHERE id_ref = :id AND referencia IN ('Delivery', 'Retirar', 'Balcão', 'Consumir Local', 'Venda')"
            );
            $stmtDelRec->execute([':id' => $id]);

            $stmt = $pdo->prepare('DELETE FROM vendas WHERE id = :id');
            $stmt->execute([':id' => $id]);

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

    public function definirEntregador(int $pedidoId, int $entregadorId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE vendas SET entregador = :entregador WHERE id = :id');
        $stmt->execute([
            ':entregador' => $entregadorId,
            ':id' => $pedidoId,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarEntregasPendentes(int $entregadorId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM vendas
             WHERE entregador = :entregador AND pago_entregador = 'Não'
             ORDER BY id ASC"
        );
        $stmt->execute([':entregador' => $entregadorId]);

        return $stmt->fetchAll();
    }

    public function marcarEntregasPagas(int $entregadorId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "UPDATE vendas SET pago_entregador = 'Sim'
             WHERE entregador = :entregador AND pago_entregador = 'Não'"
        );
        $stmt->execute([':entregador' => $entregadorId]);
    }

    public function totalVendasNoDia(): float
    {
        $pdo = Database::connection();
        return (float) $pdo->query(
            "SELECT COALESCE(SUM(valor), 0)
             FROM vendas
             WHERE data = CURRENT_DATE AND pago = 'Sim' AND status <> 'Cancelado'"
        )->fetchColumn();
    }

    public function totalVendasNoPeriodo(string $dataInicial, string $dataFinal): float
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0)
             FROM vendas
             WHERE data >= :data_inicial
               AND data <= :data_final
               AND pago = 'Sim'
               AND status <> 'Cancelado'"
        );
        $stmt->execute([
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ]);

        return (float) $stmt->fetchColumn();
    }

    /**
     * Retorna array de 12 posições (índices 0..11) com total de vendas pagas não canceladas por mês.
     *
     * @return list<float>
     */
    public function totaisMensaisPorAno(int $ano): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT EXTRACT(MONTH FROM data)::int AS mes, COALESCE(SUM(valor), 0) AS total
             FROM vendas
             WHERE pago = 'Sim'
               AND status <> 'Cancelado'
               AND data >= :inicio
               AND data <= :fim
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
     * Lista vendas pagas para o relatório de vendas.
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaRelatorio(
        string $dataInicial,
        string $dataFinal,
        string $statusFiltro = '',
        string $formaPgto = ''
    ): array {
        $pdo = Database::connection();

        $where = [
            'v.data >= :data_inicial',
            'v.data <= :data_final',
            "v.pago = 'Sim'",
        ];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusFiltro !== '') {
            $where[] = 'v.status = :status';
            $params[':status'] = $statusFiltro;
        }

        if ($formaPgto !== '') {
            $where[] = 'v.tipo_pgto = :forma_pgto';
            $params[':forma_pgto'] = $formaPgto;
        }

        $sql = "SELECT
                    v.*,
                    COALESCE(
                        NULLIF(c.nome, ''),
                        CASE WHEN NULLIF(TRIM(COALESCE(v.mesa, '')), '') IS NOT NULL AND TRIM(v.mesa) <> '0' THEN 'Mesa: ' || TRIM(v.mesa) ELSE NULL END,
                        NULLIF(TRIM(COALESCE(v.nome_cliente, '')), ''),
                        'Nenhum!'
                    ) AS nome_cliente,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM vendas v
                LEFT JOIN clientes c ON c.id = v.cliente
                LEFT JOIN usuarios ub ON ub.id = v.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY v.data ASC, v.hora ASC, v.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Busca uma venda/pedido por ID com os dados completos do cliente (para comprovante).
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorIdComCliente(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                v.*,
                COALESCE(
                    NULLIF(c.nome, ''),
                    CASE WHEN NULLIF(TRIM(COALESCE(v.mesa, '')), '') IS NOT NULL AND TRIM(v.mesa) <> '0' THEN 'Mesa: ' || TRIM(v.mesa) ELSE NULL END,
                    NULLIF(TRIM(COALESCE(v.nome_cliente, '')), ''),
                    'Nenhum!'
                ) AS nome_cliente,
                COALESCE(c.telefone, '') AS telefone_cliente,
                COALESCE(c.rua, '') AS rua_cliente,
                COALESCE(c.numero, '') AS numero_cliente,
                COALESCE(c.complemento, '') AS complemento_cliente,
                COALESCE(c.bairro, '') AS bairro_cliente,
                COALESCE(c.cep, '') AS cep_cliente,
                COALESCE(c.cidade, '') AS cidade_cliente
             FROM vendas v
             LEFT JOIN clientes c ON c.id = v.cliente
             WHERE v.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function proximoNumeroPedidoHoje(): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT COALESCE(MAX(pedido), 0) FROM vendas WHERE data = CURRENT_DATE');

        return ((int) $stmt->fetchColumn()) + 1;
    }

    public function marcarImpresso(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE vendas SET impressao = 'Sim' WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    /**
     * @param array{
     *     cliente: int,
     *     valor: float,
     *     total_pago: float,
     *     troco: float,
     *     obs: string,
     *     taxa_entrega: float,
     *     tipo_pgto: string,
     *     entrega: string,
     *     mesa?: string,
     *     nome_cliente?: string,
     *     cupom?: float,
     *     pago?: string,
     *     ref_api?: string,
     *     pedido?: int
     * } $dados
     */
    public function criarPedido(array $dados): int
    {
        $pdo = Database::connection();
        $numeroPedido = isset($dados['pedido']) && (int) $dados['pedido'] > 0
            ? (int) $dados['pedido']
            : $this->proximoNumeroPedidoHoje();
        $pago = (($dados['pago'] ?? 'Não') === 'Sim') ? 'Sim' : 'Não';
        $refApi = mb_substr(trim((string) ($dados['ref_api'] ?? '')), 0, 50);
        $tipoPedido = mb_substr(trim((string) ($dados['tipo_pedido'] ?? '')), 0, 35);
        $caixaId = max(0, (int) ($dados['caixa'] ?? 0));

        $stmt = $pdo->prepare(
            "INSERT INTO vendas (
                cliente,
                valor,
                total_pago,
                troco,
                data,
                hora,
                status,
                pago,
                obs,
                taxa_entrega,
                tipo_pgto,
                usuario_baixa,
                entrega,
                mesa,
                nome_cliente,
                cupom,
                entregador,
                pago_entregador,
                pedido,
                ref_api,
                tipo_pedido,
                caixa
             ) VALUES (
                :cliente,
                :valor,
                :total_pago,
                :troco,
                CURRENT_DATE,
                CURRENT_TIME(0),
                'Iniciado',
                :pago,
                :obs,
                :taxa_entrega,
                :tipo_pgto,
                0,
                :entrega,
                :mesa,
                :nome_cliente,
                :cupom,
                0,
                'Não',
                :pedido,
                :ref_api,
                :tipo_pedido,
                :caixa
             )
             RETURNING id"
        );
        $stmt->execute([
            ':cliente' => $dados['cliente'],
            ':valor' => round($dados['valor'], 2),
            ':total_pago' => round($dados['total_pago'], 2),
            ':troco' => round($dados['troco'], 2),
            ':pago' => $pago,
            ':obs' => mb_substr(trim($dados['obs']), 0, 255),
            ':taxa_entrega' => round($dados['taxa_entrega'], 2),
            ':tipo_pgto' => trim($dados['tipo_pgto']),
            ':entrega' => trim($dados['entrega']),
            ':mesa' => mb_substr(trim((string) ($dados['mesa'] ?? '')), 0, 15),
            ':nome_cliente' => mb_substr(trim((string) ($dados['nome_cliente'] ?? '')), 0, 50),
            ':cupom' => round((float) ($dados['cupom'] ?? 0), 2),
            ':pedido' => $numeroPedido,
            ':ref_api' => $refApi !== '' ? $refApi : null,
            ':tipo_pedido' => $tipoPedido,
            ':caixa' => $caixaId,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
