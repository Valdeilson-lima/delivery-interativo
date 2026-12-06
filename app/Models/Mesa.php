<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Mesa
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM mesas ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM mesas ORDER BY id ASC')->fetchAll();
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM mesas WHERE nome = :nome LIMIT 1');
        $stmt->execute([':nome' => $nome]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['id'] !== $ignorarId;
    }

    public function salvar(int $id, string $nome): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO mesas (nome) VALUES (:nome)');
            $stmt->execute([':nome' => $nome]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE mesas SET nome = :nome WHERE id = :id');
        $stmt->execute([':nome' => $nome, ':id' => $id]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM mesas WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
