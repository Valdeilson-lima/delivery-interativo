<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Acesso
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT a.*, COALESCE(g.nome, 'Nenhum!') AS nome_grupo
             FROM acessos a
             LEFT JOIN grupo_acessos g ON g.id = a.grupo
             ORDER BY a.id DESC"
        )->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM acessos ORDER BY id ASC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorGrupo(int $grupoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM acessos WHERE grupo = :grupo ORDER BY id ASC');
        $stmt->execute([':grupo' => $grupoId]);

        return $stmt->fetchAll();
    }

    public function nomeEmUsoNoGrupo(string $nome, int $grupo, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM acessos WHERE nome = :nome AND grupo = :grupo LIMIT 1');
        $stmt->execute([':nome' => $nome, ':grupo' => $grupo]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['id'] !== $ignorarId;
    }

    public function chaveEmUsoNoGrupo(string $chave, int $grupo, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM acessos WHERE chave = :chave AND grupo = :grupo LIMIT 1');
        $stmt->execute([':chave' => $chave, ':grupo' => $grupo]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['id'] !== $ignorarId;
    }

    public function salvar(int $id, string $nome, string $chave, int $grupo): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO acessos (nome, chave, grupo) VALUES (:nome, :chave, :grupo)'
            );
            $stmt->execute([
                ':nome' => $nome,
                ':chave' => $chave,
                ':grupo' => $grupo,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE acessos SET nome = :nome, chave = :chave, grupo = :grupo WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $nome,
            ':chave' => $chave,
            ':grupo' => $grupo,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM usuarios_permissoes WHERE permissao = :id');
        $stmt->execute([':id' => $id]);

        $stmt = $pdo->prepare('DELETE FROM acessos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
