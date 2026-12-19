<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class AberturaMesa
{
    /**
     * @return array<string, mixed>|null
     */
    public function buscarAbertaPorMesa(int $mesaId): ?array
    {
        if ($mesaId <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT am.*, COALESCE(u.nome, '') AS nome_garcon
             FROM abertura_mesa am
             LEFT JOIN usuarios u ON u.id = am.garcon
             WHERE am.mesa = :mesa AND am.status = 'Aberta'
             ORDER BY am.id DESC
             LIMIT 1"
        );
        $stmt->execute([':mesa' => $mesaId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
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
                am.*,
                COALESCE(m.nome, '') AS nome_mesa,
                COALESCE(u.nome, '') AS nome_garcon
             FROM abertura_mesa am
             LEFT JOIN mesas m ON m.id = am.mesa
             LEFT JOIN usuarios u ON u.id = am.garcon
             WHERE am.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function abrirOuAtualizar(
        int $idAbertura,
        int $mesaId,
        string $cliente,
        int $garconId,
        string $obs,
        int $pessoas
    ): int {
        $pdo = Database::connection();
        $clienteLimpo = mb_substr(trim($cliente), 0, 50);
        $obsLimpo = mb_substr(trim($obs), 0, 255);
        $pessoasLimpo = max(1, $pessoas);

        $pdo->beginTransaction();
        try {
            if ($idAbertura <= 0) {
                $stmt = $pdo->prepare(
                    "INSERT INTO abertura_mesa (
                        mesa, cliente, data, horario_abertura, garcon, status, obs, pessoas
                     ) VALUES (
                        :mesa, :cliente, CURRENT_DATE, CURRENT_TIME, :garcon, 'Aberta', :obs, :pessoas
                     )
                     RETURNING id"
                );
                $stmt->execute([
                    ':mesa' => $mesaId,
                    ':cliente' => $clienteLimpo,
                    ':garcon' => max(0, $garconId),
                    ':obs' => $obsLimpo,
                    ':pessoas' => $pessoasLimpo,
                ]);
                $idAbertura = (int) $stmt->fetchColumn();
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE abertura_mesa
                     SET cliente = :cliente, garcon = :garcon, obs = :obs, pessoas = :pessoas
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':cliente' => $clienteLimpo,
                    ':garcon' => max(0, $garconId),
                    ':obs' => $obsLimpo,
                    ':pessoas' => $pessoasLimpo,
                    ':id' => $idAbertura,
                ]);
            }

            if ($mesaId > 0) {
                $pdo->prepare("UPDATE mesas SET status = 'Aberta' WHERE id = :id")->execute([':id' => $mesaId]);
            }

            $pdo->commit();
            return $idAbertura;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function fechar(
        int $idAbertura,
        int $mesaId,
        int $garconId,
        float $totalItens,
        float $comissao,
        float $couvert,
        float $subtotal,
        string $formaPgto,
        string $obs,
        int $usuarioId,
        float $valorAdiantado = 0.0
    ): void {
        if ($idAbertura <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "UPDATE abertura_mesa
                 SET garcon = :garcon,
                     total = :total,
                     horario_fechamento = CURRENT_TIME,
                     status = 'Fechada',
                     obs = :obs,
                     comissao_garcon = :comissao,
                     couvert = :couvert,
                     subtotal = :subtotal,
                     forma_pgto = :forma_pgto,
                     valor_adiantado = :valor_adiantado
                 WHERE id = :id"
            );
            $stmt->execute([
                ':garcon' => max(0, $garconId),
                ':total' => round($totalItens, 2),
                ':obs' => mb_substr(trim($obs), 0, 255),
                ':comissao' => round($comissao, 2),
                ':couvert' => round($couvert, 2),
                ':subtotal' => round($subtotal, 2),
                ':forma_pgto' => mb_substr(trim($formaPgto), 0, 35),
                ':valor_adiantado' => round(max(0.0, $valorAdiantado), 2),
                ':id' => $idAbertura,
            ]);

            if ($mesaId > 0) {
                $pdo->prepare("UPDATE mesas SET status = 'Fechada' WHERE id = :id")->execute([':id' => $mesaId]);
            }

            $caixaId = $usuarioId > 0 ? (new Caixa())->buscarIdAbertoPorOperador($usuarioId) : 0;

            // Lança comissão do garçom em Contas a Pagar (quando houver comissão)
            if ($comissao > 0) {
                $stmtPagar = $pdo->prepare(
                    "INSERT INTO pagar (
                        descricao, tipo, valor, subtotal, data_lanc, data_venc, usuario_lanc,
                        foto, pessoa, pago, funcionario, referencia, id_ref, comissao, caixa
                     ) VALUES (
                        'Comissão Garçon', 'Comissão', :valor, :subtotal, CURRENT_DATE, CURRENT_DATE, :usuario_lanc,
                        'sem-foto.jpg', 0, 'Não', :funcionario, 'Comissão', :id_ref, 'Garçon', :caixa
                     )"
                );
                $stmtPagar->execute([
                    ':valor' => round($comissao, 2),
                    ':subtotal' => round($comissao, 2),
                    ':usuario_lanc' => $usuarioId,
                    ':funcionario' => max(0, $garconId),
                    ':id_ref' => $idAbertura,
                    ':caixa' => $caixaId,
                ]);
            }

            // Lança recebimento da venda da mesa em Contas a Receber
            if ($subtotal > 0) {
                $stmtReceber = $pdo->prepare(
                    "INSERT INTO receber (
                        descricao, tipo, valor, subtotal, data_lanc, data_venc, data_pgto, hora,
                        usuario_lanc, usuario_baixa, foto, pessoa, pago, forma_pgto, referencia, id_ref, caixa
                     ) VALUES (
                        'Venda Mesa', 'Venda', :valor, :subtotal, CURRENT_DATE, CURRENT_DATE, CURRENT_DATE, CURRENT_TIME,
                        :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', 0, 'Sim', :forma_pgto, 'Venda', :id_ref, :caixa
                     )"
                );
                $stmtReceber->execute([
                    ':valor' => round($subtotal, 2),
                    ':subtotal' => round($subtotal, 2),
                    ':usuario_lanc' => $usuarioId,
                    ':usuario_baixa' => $usuarioId,
                    ':forma_pgto' => mb_substr(trim($formaPgto), 0, 35),
                    ':id_ref' => $idAbertura,
                    ':caixa' => $caixaId,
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

    /**
     * Lista aberturas de mesa fechadas em um intervalo de datas (Módulo 17 - Lista Pedidos Mesas).
     *
     * @return list<array<string, mixed>>
     */
    public function listarFechadasPorPeriodo(string $dataInicial, string $dataFinal): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                am.*,
                COALESCE(m.nome, '') AS nome_mesa,
                COALESCE(u.nome, '') AS nome_garcon,
                COALESCE(fp.nome, NULLIF(am.forma_pgto, ''), '') AS nome_forma_pgto
             FROM abertura_mesa am
             LEFT JOIN mesas m ON m.id = am.mesa
             LEFT JOIN usuarios u ON u.id = am.garcon
             LEFT JOIN formas_pgto fp ON CAST(fp.id AS TEXT) = am.forma_pgto
             WHERE am.status = 'Fechada'
               AND am.data >= :data_inicial
               AND am.data <= :data_final
             ORDER BY am.data ASC, am.horario_abertura DESC"
        );
        $stmt->execute([
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ]);

        return $stmt->fetchAll();
    }
}
