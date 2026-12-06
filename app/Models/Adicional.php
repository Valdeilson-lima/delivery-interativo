<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Adicional
{
    /**
     * Lista os adicionais ativos de um produto no PostgreSQL (vitrine).
     *
     * @return list<array<string, mixed>>
     */
    public function listarAtivosPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM adicionais WHERE produto = :produto AND ativo = 'Sim' ORDER BY id ASC"
        );
        $stmt->execute([':produto' => $produtoId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['valor_formatado'] = Variacao::formatarValor((float) ($row['valor'] ?? 0));
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarAdminPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM adicionais WHERE produto = :produto ORDER BY id DESC');
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    public function nomeEmUso(int $produtoId, string $nome): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM adicionais WHERE produto = :produto AND nome = :nome LIMIT 1');
        $stmt->execute([
            ':produto' => $produtoId,
            ':nome' => $nome,
        ]);

        return $stmt->fetch() !== false;
    }

    public function inserir(int $produtoId, string $nome, float $valor): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO adicionais (produto, nome, valor, ativo) VALUES (:produto, :nome, :valor, :ativo)'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':nome' => $nome,
            ':valor' => $valor,
            ':ativo' => 'Sim',
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM adicionais WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE adicionais SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }
}
