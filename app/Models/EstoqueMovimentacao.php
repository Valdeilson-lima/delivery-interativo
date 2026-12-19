<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;
use Throwable;

final class EstoqueMovimentacao
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarEntradas(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT
                e.id,
                e.produto,
                e.quantidade,
                e.motivo,
                e.usuario,
                e.data,
                COALESCE(p.nome, 'Sem Referência!') AS nome_produto,
                COALESCE(p.foto, 'sem-foto.jpg') AS foto_produto,
                COALESCE(u.nome, 'Sem Referência!') AS nome_usuario
             FROM entradas e
             LEFT JOIN produtos p ON p.id = e.produto
             LEFT JOIN usuarios u ON u.id = e.usuario
             ORDER BY e.id DESC"
        )->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarSaidas(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT
                s.id,
                s.produto,
                s.quantidade,
                s.motivo,
                s.usuario,
                s.data,
                COALESCE(p.nome, 'Sem Referência!') AS nome_produto,
                COALESCE(p.foto, 'sem-foto.jpg') AS foto_produto,
                COALESCE(u.nome, 'Sem Referência!') AS nome_usuario
             FROM saidas s
             LEFT JOIN produtos p ON p.id = s.produto
             LEFT JOIN usuarios u ON u.id = s.usuario
             ORDER BY s.id DESC"
        )->fetchAll();
    }

    public function registrarEntrada(int $produtoId, int $quantidade, string $motivo, int $usuarioId): void
    {
        if ($produtoId <= 0 || $quantidade <= 0) {
            throw new RuntimeException('Informe um produto e uma quantidade válida!');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $update = $pdo->prepare('UPDATE produtos SET estoque = estoque + :quantidade WHERE id = :id');
            $update->execute([
                ':quantidade' => $quantidade,
                ':id' => $produtoId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Produto não encontrado para entrada de estoque!');
            }

            $insert = $pdo->prepare(
                'INSERT INTO entradas (produto, quantidade, motivo, usuario, data)
                 VALUES (:produto, :quantidade, :motivo, :usuario, CURRENT_DATE)'
            );
            $insert->execute([
                ':produto' => $produtoId,
                ':quantidade' => $quantidade,
                ':motivo' => mb_substr($motivo, 0, 50),
                ':usuario' => $usuarioId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function registrarSaida(int $produtoId, int $quantidade, string $motivo, int $usuarioId): void
    {
        if ($produtoId <= 0 || $quantidade <= 0) {
            throw new RuntimeException('Informe um produto e uma quantidade válida!');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $update = $pdo->prepare(
                'UPDATE produtos
                 SET estoque = estoque - :quantidade
                 WHERE id = :id AND estoque >= :quantidade_min'
            );
            $update->execute([
                ':quantidade' => $quantidade,
                ':quantidade_min' => $quantidade,
                ':id' => $produtoId,
            ]);

            if ($update->rowCount() !== 1) {
                $check = $pdo->prepare('SELECT estoque FROM produtos WHERE id = :id LIMIT 1');
                $check->execute([':id' => $produtoId]);
                $estoqueAtual = $check->fetchColumn();
                if ($estoqueAtual === false) {
                    throw new RuntimeException('Produto não encontrado para saída de estoque!');
                }
                throw new RuntimeException('Estoque insuficiente! Estoque disponível: ' . (int) $estoqueAtual . '.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO saidas (produto, quantidade, motivo, usuario, data)
                 VALUES (:produto, :quantidade, :motivo, :usuario, CURRENT_DATE)'
            );
            $insert->execute([
                ':produto' => $produtoId,
                ':quantidade' => $quantidade,
                ':motivo' => mb_substr($motivo, 0, 50),
                ':usuario' => $usuarioId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
