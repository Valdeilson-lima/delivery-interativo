<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Variacao
{
    /**
     * Lista as variações ativas de um produto no PostgreSQL (vitrine).
     *
     * @return list<array<string, mixed>>
     */
    public function listarAtivasPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM variacoes WHERE produto = :produto AND ativo = 'Sim' ORDER BY id ASC"
        );
        $stmt->execute([':produto' => $produtoId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['valor_formatado'] = self::formatarValor((float) ($row['valor'] ?? 0));
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM variacoes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Busca uma variação específica pelo produto e nome da variação.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorProdutoENome(int $produtoId, string $nome): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM variacoes WHERE produto = :produto AND nome = :nome LIMIT 1'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':nome' => trim($nome),
        ]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarAdminPorProduto(int $produtoId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM variacoes WHERE produto = :produto ORDER BY id DESC');
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    public function siglaEmUso(int $produtoId, string $sigla, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM variacoes WHERE produto = :produto AND sigla = :sigla AND id <> :id LIMIT 1'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':sigla' => $sigla,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function inserir(int $produtoId, string $sigla, string $nome, float $valor, string $descricao): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO variacoes (produto, sigla, nome, descricao, valor, ativo)
             VALUES (:produto, :sigla, :nome, :descricao, :valor, :ativo)'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':sigla' => $sigla,
            ':nome' => $nome,
            ':descricao' => $descricao,
            ':valor' => $valor,
            ':ativo' => 'Sim',
        ]);
    }

    public function atualizar(int $id, int $produtoId, string $sigla, string $nome, float $valor, string $descricao): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE variacoes
             SET produto = :produto, sigla = :sigla, nome = :nome, descricao = :descricao, valor = :valor
             WHERE id = :id'
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':sigla' => $sigla,
            ':nome' => $nome,
            ':descricao' => $descricao,
            ':valor' => $valor,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM variacoes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE variacoes SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    public static function formatarValor(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }
}
