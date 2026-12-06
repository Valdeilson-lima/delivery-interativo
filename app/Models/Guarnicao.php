<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Guarnicao
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarAtivasPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM guarnicoes WHERE produto = :produto AND ativo = 'Sim' ORDER BY id ASC"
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
        $stmt = $pdo->prepare('SELECT * FROM guarnicoes WHERE produto = :produto ORDER BY id DESC');
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM guarnicoes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function nomeEmUso(int $produtoId, string $nome): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM guarnicoes WHERE produto = :produto AND nome = :nome LIMIT 1');
        $stmt->execute([':produto' => $produtoId, ':nome' => trim($nome)]);

        return $stmt->fetch() !== false;
    }

    public function inserir(int $produtoId, string $nome): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO guarnicoes (produto, nome, ativo) VALUES (:produto, :nome, 'Sim')"
        );
        $stmt->execute([':produto' => $produtoId, ':nome' => trim($nome)]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM guarnicoes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $acao): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE guarnicoes SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $acao === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }
}
