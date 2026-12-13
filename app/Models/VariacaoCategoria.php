<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class VariacaoCategoria
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorCategoria(int $categoriaId, string $ordem = 'DESC'): array
    {
        if ($categoriaId <= 0) {
            return [];
        }

        $dir = strtoupper($ordem) === 'ASC' ? 'ASC' : 'DESC';
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT * FROM variacoes_cat WHERE categoria = :categoria ORDER BY id {$dir}");
        $stmt->execute([':categoria' => $categoriaId]);

        return $stmt->fetchAll();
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
        $stmt = $pdo->prepare('SELECT * FROM variacoes_cat WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function existeSiglaNaCategoria(int $categoriaId, string $sigla): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM variacoes_cat WHERE categoria = :categoria AND UPPER(sigla) = UPPER(:sigla) LIMIT 1'
        );
        $stmt->execute([
            ':categoria' => $categoriaId,
            ':sigla' => $sigla,
        ]);

        return $stmt->fetch() !== false;
    }

    public function criar(int $categoriaId, string $sigla, string $nome, string $descricao, int $sabores): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO variacoes_cat (categoria, sigla, nome, descricao, sabores)
             VALUES (:categoria, :sigla, :nome, :descricao, :sabores)
             RETURNING id'
        );
        $stmt->execute([
            ':categoria' => $categoriaId,
            ':sigla' => mb_substr($sigla, 0, 15),
            ':nome' => mb_substr($nome, 0, 35),
            ':descricao' => mb_substr($descricao, 0, 50),
            ':sabores' => max(0, $sabores),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM variacoes_cat WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
