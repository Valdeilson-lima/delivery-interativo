<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class ValorAdiantamento
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorAbertura(int $aberturaId): array
    {
        if ($aberturaId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                va.*,
                COALESCE(fp.nome, NULLIF(va.forma_pgto, ''), '') AS nome_forma_pgto
             FROM valor_adiantamento va
             LEFT JOIN formas_pgto fp ON (CAST(fp.id AS TEXT) = va.forma_pgto OR LOWER(fp.nome) = LOWER(va.forma_pgto))
             WHERE va.abertura = :abertura
             ORDER BY va.id DESC"
        );
        $stmt->execute([':abertura' => $aberturaId]);

        return $stmt->fetchAll();
    }

    public function somarPorAbertura(int $aberturaId): float
    {
        if ($aberturaId <= 0) {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(valor), 0) FROM valor_adiantamento WHERE abertura = :abertura'
        );
        $stmt->execute([':abertura' => $aberturaId]);

        return round((float) $stmt->fetchColumn(), 2);
    }

    public function salvar(int $aberturaId, string $nome, float $valor, int $usuarioId, string $formaPgto = '', int $caixaId = 0): int
    {
        if ($aberturaId <= 0 || $valor <= 0) {
            return 0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $formaLimpa = mb_substr(trim($formaPgto), 0, 35);
            if ($caixaId <= 0 && $usuarioId > 0) {
                $caixaId = (new Caixa())->buscarIdAbertoPorOperador($usuarioId);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO valor_adiantamento (abertura, valor, nome, forma_pgto)
                 VALUES (:abertura, :valor, :nome, :forma_pgto)
                 RETURNING id'
            );
            $stmt->execute([
                ':abertura' => $aberturaId,
                ':valor' => round($valor, 2),
                ':nome' => mb_substr(trim($nome), 0, 50),
                ':forma_pgto' => $formaLimpa,
            ]);
            $adiantamentoId = (int) $stmt->fetchColumn();

            $stmtRec = $pdo->prepare(
                "INSERT INTO receber (
                    descricao, tipo, valor, subtotal, data_lanc, data_venc, data_pgto, hora,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    forma_pgto, referencia, id_ref, adiantamento, caixa
                 ) VALUES (
                    'Adiantamento Mesa', 'Abertura', :valor, :subtotal, CURRENT_DATE, CURRENT_DATE, CURRENT_DATE, CURRENT_TIME,
                    :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', 0, 'Sim',
                    :forma_pgto, 'Adiantamento Mesa', :id_ref, :adiantamento, :caixa
                 )"
            );
            $stmtRec->execute([
                ':valor' => round($valor, 2),
                ':subtotal' => round($valor, 2),
                ':usuario_lanc' => $usuarioId,
                ':usuario_baixa' => $usuarioId,
                ':forma_pgto' => $formaLimpa,
                ':id_ref' => $aberturaId,
                ':adiantamento' => $adiantamentoId,
                ':caixa' => $caixaId,
            ]);

            $pdo->commit();
            return $adiantamentoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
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
        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM valor_adiantamento WHERE id = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM receber WHERE adiantamento = :id')->execute([':id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
