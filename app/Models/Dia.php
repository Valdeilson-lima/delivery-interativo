<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Dia
{
    public const DIAS_SEMANA = [
        'Domingo',
        'Segunda-Feira',
        'Terça-Feira',
        'Quarta-Feira',
        'Quinta-Feira',
        'Sexta-Feira',
        'Sábado',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM dias ORDER BY id DESC')->fetchAll();
    }

    public function diaEmUso(string $dia, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM dias WHERE dia = :dia AND id <> :id LIMIT 1');
        $stmt->execute([
            ':dia' => $dia,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function estaFechado(string $dia): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT 1 FROM dias WHERE dia = :dia LIMIT 1');
        $stmt->execute([':dia' => $dia]);

        return $stmt->fetch() !== false;
    }

    public function salvar(int $id, string $dia): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO dias (dia) VALUES (:dia)');
            $stmt->execute([':dia' => $dia]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE dias SET dia = :dia WHERE id = :id');
        $stmt->execute([
            ':dia' => $dia,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM dias WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
