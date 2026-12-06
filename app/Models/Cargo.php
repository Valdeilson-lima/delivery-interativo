<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cargo
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM cargos ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM cargos ORDER BY nome ASC')->fetchAll();
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM cargos WHERE nome = :nome AND id <> :id LIMIT 1');
        $stmt->execute([
            ':nome' => $nome,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvar(int $id, string $nome): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO cargos (nome) VALUES (:nome)');
            $stmt->execute([':nome' => $nome]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE cargos SET nome = :nome WHERE id = :id');
        $stmt->execute([
            ':nome' => $nome,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM cargos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
