<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class GrupoAcesso
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            'SELECT g.*,
                    (SELECT COUNT(*) FROM acessos a WHERE a.grupo = g.id) AS total_acessos
             FROM grupo_acessos g
             ORDER BY g.id DESC'
        )->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM grupo_acessos ORDER BY id ASC')->fetchAll();
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM grupo_acessos WHERE nome = :nome LIMIT 1');
        $stmt->execute([':nome' => $nome]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['id'] !== $ignorarId;
    }

    public function contarAcessos(int $id): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM acessos WHERE grupo = :grupo');
        $stmt->execute([':grupo' => $id]);

        return (int) $stmt->fetchColumn();
    }

    public function salvar(int $id, string $nome): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO grupo_acessos (nome) VALUES (:nome)');
            $stmt->execute([':nome' => $nome]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE grupo_acessos SET nome = :nome WHERE id = :id');
        $stmt->execute([':nome' => $nome, ':id' => $id]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM grupo_acessos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
