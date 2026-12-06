<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Ingrediente
{
    /**
     * Lista os ingredientes ativos de um produto no PostgreSQL (vitrine).
     *
     * @return list<array<string, mixed>>
     */
    public function listarAtivosPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM ingredientes WHERE produto = :produto AND ativo = 'Sim' ORDER BY id ASC"
        );
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarAdminPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM ingredientes WHERE produto = :produto ORDER BY id DESC');
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    public function nomeEmUso(int $produtoId, string $nome): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM ingredientes WHERE produto = :produto AND nome = :nome LIMIT 1');
        $stmt->execute([
            ':produto' => $produtoId,
            ':nome' => $nome,
        ]);

        return $stmt->fetch() !== false;
    }

    public function inserir(int $produtoId, string $nome): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO ingredientes (produto, nome, ativo) VALUES (:produto, :nome, :ativo)'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':nome' => $nome,
            ':ativo' => 'Sim',
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM ingredientes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE ingredientes SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }
}
