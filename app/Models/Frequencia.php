<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;

final class Frequencia
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM frequencias ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM frequencias ORDER BY id ASC')->fetchAll();
    }

    public function nomeEmUso(string $frequencia, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM frequencias WHERE LOWER(frequencia) = LOWER(:frequencia) AND id <> :id LIMIT 1'
        );
        $stmt->execute([
            ':frequencia' => trim($frequencia),
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvar(int $id, string $frequencia, int $dias): void
    {
        $pdo = Database::connection();
        $nomeLimpo = mb_substr(trim($frequencia), 0, 25);
        $diasLimpo = max(0, $dias);

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO frequencias (frequencia, dias) VALUES (:frequencia, :dias)');
            $stmt->execute([
                ':frequencia' => $nomeLimpo,
                ':dias' => $diasLimpo,
            ]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE frequencias SET frequencia = :frequencia, dias = :dias WHERE id = :id');
        $stmt->execute([
            ':frequencia' => $nomeLimpo,
            ':dias' => $diasLimpo,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM frequencias WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function calcularProximoVencimento(string $dataVencimento, int $dias): string
    {
        if ($dias <= 0) {
            return $dataVencimento;
        }

        $base = DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($dataVencimento), 0, 10));
        if ($base === false) {
            return $dataVencimento;
        }

        $meses = match ($dias) {
            30, 31 => 1,
            90 => 3,
            180 => 6,
            360, 365 => 12,
            default => 0,
        };

        if ($meses > 0) {
            $diaOriginal = (int) $base->format('d');
            $primeiroDiaDestino = $base->modify('first day of this month')->modify("+{$meses} months");
            $ultimoDiaDestino = (int) $primeiroDiaDestino->format('t');
            $diaFinal = min($diaOriginal, $ultimoDiaDestino);

            return $primeiroDiaDestino->setDate(
                (int) $primeiroDiaDestino->format('Y'),
                (int) $primeiroDiaDestino->format('m'),
                $diaFinal
            )->format('Y-m-d');
        }

        return $base->modify("+{$dias} days")->format('Y-m-d');
    }
}
