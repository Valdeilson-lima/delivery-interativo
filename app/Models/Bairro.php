<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Bairro
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM bairros ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM bairros ORDER BY nome ASC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM bairros ORDER BY id ASC')->fetchAll();
    }

    public function obterValorPorNome(string $nome): float
    {
        $nomeLimpo = trim($nome);
        if ($nomeLimpo === '') {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT valor FROM bairros WHERE nome = :nome LIMIT 1');
        $stmt->execute([':nome' => $nomeLimpo]);
        $valor = $stmt->fetchColumn();

        return $valor !== false ? (float) $valor : 0.0;
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM bairros WHERE nome = :nome AND id <> :id LIMIT 1');
        $stmt->execute([
            ':nome' => $nome,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvar(int $id, string $nome, float $valor): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO bairros (nome, valor) VALUES (:nome, :valor)');
            $stmt->execute([
                ':nome' => $nome,
                ':valor' => $valor,
            ]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE bairros SET nome = :nome, valor = :valor WHERE id = :id');
        $stmt->execute([
            ':nome' => $nome,
            ':valor' => $valor,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM bairros WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
