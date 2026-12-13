<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AdicionalCategoria
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorCategoria(int $categoriaId, bool $apenasAtivos = false): array
    {
        if ($categoriaId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $sql = 'SELECT * FROM adicionais_cat WHERE categoria = :categoria';
        if ($apenasAtivos) {
            $sql .= " AND ativo = 'Sim' ORDER BY id ASC";
        } else {
            $sql .= ' ORDER BY id DESC';
        }

        $stmt = $pdo->prepare($sql);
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
        $stmt = $pdo->prepare('SELECT * FROM adicionais_cat WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function existeNomeNaCategoria(int $categoriaId, string $nome): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM adicionais_cat WHERE categoria = :categoria AND LOWER(nome) = LOWER(:nome) LIMIT 1'
        );
        $stmt->execute([
            ':categoria' => $categoriaId,
            ':nome' => $nome,
        ]);

        return $stmt->fetch() !== false;
    }

    public function criar(int $categoriaId, string $nome, float $valor): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO adicionais_cat (categoria, nome, valor, ativo)
             VALUES (:categoria, :nome, :valor, 'Sim')
             RETURNING id"
        );
        $stmt->execute([
            ':categoria' => $categoriaId,
            ':nome' => mb_substr($nome, 0, 50),
            ':valor' => round($valor, 2),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE adicionais_cat SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM adicionais_cat WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
