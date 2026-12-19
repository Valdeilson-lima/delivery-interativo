<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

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

    // ==================== ADICIONAIS GLOBAIS (Módulo 15) ====================

    /**
     * @return list<array<string, mixed>>
     */
    public function listarGlobais(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM adicionais WHERE produto = 0 ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarGlobaisOrdenadoPorNome(bool $apenasAtivos = false): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT * FROM adicionais WHERE produto = 0';
        if ($apenasAtivos) {
            $sql .= " AND ativo = 'Sim'";
        }
        $sql .= ' ORDER BY nome ASC';

        return $pdo->query($sql)->fetchAll();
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
        $stmt = $pdo->prepare('SELECT * FROM adicionais WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function nomeGlobalEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM adicionais WHERE produto = 0 AND LOWER(nome) = LOWER(:nome) AND id <> :id LIMIT 1'
        );
        $stmt->execute([
            ':nome' => trim($nome),
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvarGlobal(int $id, string $nome, float $valor): void
    {
        $pdo = Database::connection();
        $nomeLimpo = mb_substr(trim($nome), 0, 50);
        $valorLimpo = round($valor, 2);

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO adicionais (produto, nome, valor, ativo) VALUES (0, :nome, :valor, 'Sim')"
            );
            $stmt->execute([
                ':nome' => $nomeLimpo,
                ':valor' => $valorLimpo,
            ]);
            return;
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('UPDATE adicionais SET nome = :nome, valor = :valor WHERE id = :id');
            $stmt->execute([
                ':nome' => $nomeLimpo,
                ':valor' => $valorLimpo,
                ':id' => $id,
            ]);

            // Propaga atualização de nome/valor para os itens de grade vinculados a este adicional
            $cascade = $pdo->prepare('UPDATE itens_grade SET valor = :valor, texto = :texto WHERE adicional = :id');
            $cascade->execute([
                ':valor' => $valorLimpo,
                ':texto' => $nomeLimpo,
                ':id' => $id,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function excluirGlobal(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM itens_grade WHERE adicional = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM adicionais WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function alterarStatusGlobal(int $id, string $ativo): void
    {
        if ($id <= 0) {
            return;
        }

        $status = $ativo === 'Sim' ? 'Sim' : 'Não';
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $pdo->prepare('UPDATE adicionais SET ativo = :ativo WHERE id = :id')->execute([
                ':ativo' => $status,
                ':id' => $id,
            ]);
            $pdo->prepare('UPDATE itens_grade SET ativo = :ativo WHERE adicional = :id')->execute([
                ':ativo' => $status,
                ':id' => $id,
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
