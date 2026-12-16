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

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM mesas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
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
            $stmt = $pdo->prepare("INSERT INTO mesas (nome, ativo, status) VALUES (:nome, 'Sim', 'Fechada')");
            $stmt->execute([':nome' => $nome]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE mesas SET nome = :nome WHERE id = :id');
        $stmt->execute([':nome' => $nome, ':id' => $id]);
    }

    public function alterarStatusAtivo(int $id, string $ativo): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE mesas SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM mesas WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
