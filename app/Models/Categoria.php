<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Slug;

final class Categoria
{
    /**
     * Lista todas as categorias ativas no PostgreSQL para a vitrine da loja,
     * indicando se possuem produtos disponíveis em estoque.
     *
     * @return list<array<string, mixed>>
     */
    public function listarVitrine(bool $incluirNaoDelivery = false): array
    {
        $pdo = Database::connection();
        $filtroDelivery = $incluirNaoDelivery ? '' : " AND COALESCE(NULLIF(c.delivery, ''), 'Sim') <> 'Não'";

        $rows = $pdo->query(
            "SELECT
                c.*,
                EXISTS (
                    SELECT 1
                    FROM produtos p
                    WHERE p.categoria = c.id
                      AND p.ativo = 'Sim'
                      AND (p.tem_estoque <> 'Sim' OR p.estoque > 0)
                ) AS tem_produtos_disponiveis
             FROM categorias c
             WHERE c.ativo = 'Sim'{$filtroDelivery}
             ORDER BY c.id ASC"
        )->fetchAll();

        foreach ($rows as &$row) {
            $temDisponivel = filter_var($row['tem_produtos_disponiveis'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $row['mostrar'] = $temDisponivel ? '' : 'ocultar';
            $row['url'] = trim((string) ($row['url'] ?? '')) !== ''
                ? (string) $row['url']
                : Slug::gerar((string) ($row['nome'] ?? ''));
            $row['foto'] = trim((string) ($row['foto'] ?? '')) !== ''
                ? (string) $row['foto']
                : 'sem-foto.jpg';
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarAdmin(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM categorias ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorId(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM categorias ORDER BY id ASC')->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categorias WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorUrl(string $url, bool $apenasAtivas = true): ?array
    {
        $pdo = Database::connection();
        $sql = 'SELECT * FROM categorias WHERE url = :url';
        if ($apenasAtivas) {
            $sql .= " AND ativo = 'Sim'";
        }
        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':url' => trim($url)]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPrimeiraAtiva(): ?array
    {
        $pdo = Database::connection();
        $row = $pdo->query("SELECT * FROM categorias WHERE ativo = 'Sim' ORDER BY id ASC LIMIT 1")->fetch();

        return is_array($row) ? $row : null;
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM categorias WHERE nome = :nome AND id <> :id LIMIT 1');
        $stmt->execute([
            ':nome' => $nome,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * @param array{nome: string, descricao: string, cor: string, foto: string, url?: string, mais_sabores?: string, delivery?: string} $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $url = isset($dados['url']) && trim($dados['url']) !== ''
            ? trim($dados['url'])
            : Slug::gerar($dados['nome']);
        $maisSabores = (($dados['mais_sabores'] ?? 'Não') === 'Sim') ? 'Sim' : 'Não';
        $delivery = (($dados['delivery'] ?? 'Sim') === 'Não') ? 'Não' : 'Sim';

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO categorias (nome, descricao, cor, ativo, foto, url, mais_sabores, delivery)
                 VALUES (:nome, :descricao, :cor, :ativo, :foto, :url, :mais_sabores, :delivery)'
            );
            $stmt->execute([
                ':nome' => $dados['nome'],
                ':descricao' => $dados['descricao'],
                ':cor' => $dados['cor'],
                ':ativo' => 'Sim',
                ':foto' => $dados['foto'],
                ':url' => $url,
                ':mais_sabores' => $maisSabores,
                ':delivery' => $delivery,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE categorias SET
                nome = :nome,
                descricao = :descricao,
                cor = :cor,
                foto = :foto,
                url = :url,
                mais_sabores = :mais_sabores,
                delivery = :delivery
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $dados['nome'],
            ':descricao' => $dados['descricao'],
            ':cor' => $dados['cor'],
            ':foto' => $dados['foto'],
            ':url' => $url,
            ':mais_sabores' => $maisSabores,
            ':delivery' => $delivery,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM categorias WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE categorias SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }
}
