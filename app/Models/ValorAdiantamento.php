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
            'SELECT * FROM valor_adiantamento WHERE abertura = :abertura ORDER BY id DESC'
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

    public function salvar(int $aberturaId, string $nome, float $valor, int $usuarioId): int
    {
        if ($aberturaId <= 0 || $valor <= 0) {
            return 0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO valor_adiantamento (abertura, valor, nome)
                 VALUES (:abertura, :valor, :nome)
                 RETURNING id'
            );
            $stmt->execute([
                ':abertura' => $aberturaId,
                ':valor' => round($valor, 2),
                ':nome' => mb_substr(trim($nome), 0, 50),
            ]);
            $adiantamentoId = (int) $stmt->fetchColumn();

            $stmtRec = $pdo->prepare(
                "INSERT INTO receber (
                    descricao, tipo, valor, data_lanc, data_venc, data_pgto,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    referencia, id_ref, adiantamento
                 ) VALUES (
                    'Adiantamento Mesa', 'Abertura', :valor, CURRENT_DATE, CURRENT_DATE, CURRENT_DATE,
                    :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', 0, 'Sim',
                    'Abertura', :id_ref, :adiantamento
                 )"
            );
            $stmtRec->execute([
                ':valor' => round($valor, 2),
                ':usuario_lanc' => $usuarioId,
                ':usuario_baixa' => $usuarioId,
                ':id_ref' => $aberturaId,
                ':adiantamento' => $adiantamentoId,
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
