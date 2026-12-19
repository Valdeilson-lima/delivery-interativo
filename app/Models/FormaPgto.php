<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class FormaPgto
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM formas_pgto ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM formas_pgto ORDER BY id ASC')->fetchAll();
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
        $stmt = $pdo->prepare('SELECT * FROM formas_pgto WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorNome(string $nome): ?array
    {
        $nomeLimpo = trim($nome);
        if ($nomeLimpo === '') {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM formas_pgto WHERE LOWER(nome) = LOWER(:nome) LIMIT 1');
        $stmt->execute([':nome' => $nomeLimpo]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM formas_pgto WHERE LOWER(nome) = LOWER(:nome) AND id <> :id LIMIT 1');
        $stmt->execute([
            ':nome' => trim($nome),
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvar(int $id, string $nome, float $taxa = 0.0): void
    {
        $pdo = Database::connection();
        $nomeLimpo = mb_substr(trim($nome), 0, 35);
        $taxaLimpa = round(max(0.0, min(100.0, $taxa)), 2);

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO formas_pgto (nome, taxa) VALUES (:nome, :taxa)');
            $stmt->execute([
                ':nome' => $nomeLimpo,
                ':taxa' => $taxaLimpa,
            ]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE formas_pgto SET nome = :nome, taxa = :taxa WHERE id = :id');
        $stmt->execute([
            ':nome' => $nomeLimpo,
            ':taxa' => $taxaLimpa,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM formas_pgto WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
