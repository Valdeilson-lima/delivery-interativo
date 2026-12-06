<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cupom
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM cupons ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorCodigo(string $codigo): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM cupons WHERE codigo = :codigo LIMIT 1');
        $stmt->execute([':codigo' => trim($codigo)]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function codigoEmUso(string $codigo, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM cupons WHERE codigo = :codigo LIMIT 1');
        $stmt->execute([':codigo' => trim($codigo)]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['id'] !== $ignorarId;
    }

    public function salvar(int $id, string $codigo, float $valor): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare('INSERT INTO cupons (codigo, valor) VALUES (:codigo, :valor)');
            $stmt->execute([
                ':codigo' => trim($codigo),
                ':valor' => round($valor, 2),
            ]);
            return;
        }

        $stmt = $pdo->prepare('UPDATE cupons SET codigo = :codigo, valor = :valor WHERE id = :id');
        $stmt->execute([
            ':codigo' => trim($codigo),
            ':valor' => round($valor, 2),
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM cupons WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function consumirPorCodigo(string $codigo): ?float
    {
        $cupom = $this->buscarPorCodigo($codigo);
        if ($cupom === null) {
            return null;
        }

        $valor = (float) ($cupom['valor'] ?? 0);
        $this->excluir((int) $cupom['id']);

        return $valor;
    }
}
