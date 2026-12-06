<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class BannerRotativo
{
    /**
     * Lista todos os banners com nome e URL da categoria associada.
     *
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT b.*,
                    COALESCE(c.nome, 'Sem Categoria!') AS nome_categoria,
                    COALESCE(c.url, '') AS url_categoria
             FROM banner_rotativo b
             LEFT JOIN categorias c ON c.id = b.categoria
             ORDER BY b.id DESC"
        )->fetchAll();
    }

    /**
     * Lista banners na ordem de exibição da vitrine.
     *
     * @return list<array<string, mixed>>
     */
    public function listarVitrine(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT b.*,
                    COALESCE(c.url, '') AS url_categoria
             FROM banner_rotativo b
             LEFT JOIN categorias c ON c.id = b.categoria
             ORDER BY b.id ASC"
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM banner_rotativo WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function salvar(int $id, int $categoriaId, string $foto): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO banner_rotativo (categoria, foto) VALUES (:categoria, :foto)'
            );
            $stmt->execute([
                ':categoria' => $categoriaId,
                ':foto' => $foto,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE banner_rotativo SET categoria = :categoria, foto = :foto WHERE id = :id'
        );
        $stmt->execute([
            ':categoria' => $categoriaId,
            ':foto' => $foto,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM banner_rotativo WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
