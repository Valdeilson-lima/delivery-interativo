<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Grade
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorProduto(int $produtoId, bool $apenasAtivas = false): array
    {
        if ($produtoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $sql = 'SELECT * FROM grades WHERE produto = :produto';
        if ($apenasAtivas) {
            $sql .= " AND ativo = 'Sim' ORDER BY id ASC";
        } else {
            $sql .= ' ORDER BY id DESC';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetchAll();
    }

    /**
     * Retorna as grades ativas de um produto já com seus itens ativos carregados.
     *
     * @return list<array<string, mixed>>
     */
    public function listarAtivasComItensPorProduto(int $produtoId): array
    {
        $grades = $this->listarPorProduto($produtoId, true);
        if ($grades === []) {
            return [];
        }

        foreach ($grades as &$grade) {
            $gradeId = (int) ($grade['id'] ?? 0);
            $itens = $this->listarItensPorGrade($gradeId, true);
            foreach ($itens as &$item) {
                $item['valor'] = (float) ($item['valor'] ?? 0);
                $item['valor_formatado'] = Variacao::formatarValor($item['valor']);
            }
            unset($item);
            $grade['itens'] = $itens;
        }
        unset($grade);

        return $grades;
    }

    public function criarGrade(
        int $produtoId,
        string $tipoItem,
        string $valorItem,
        string $texto,
        int $limite,
        string $nomeComprovante
    ): int {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO grades (produto, tipo_item, valor_item, texto, limite, ativo, nome_comprovante)
             VALUES (:produto, :tipo_item, :valor_item, :texto, :limite, 'Sim', :nome_comprovante)
             RETURNING id"
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':tipo_item' => mb_substr($tipoItem, 0, 30),
            ':valor_item' => mb_substr($valorItem, 0, 30),
            ':texto' => mb_substr($texto, 0, 70),
            ':limite' => max(0, $limite),
            ':nome_comprovante' => mb_substr($nomeComprovante, 0, 70),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function alterarStatusGrade(int $id, string $ativo): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE grades SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    public function excluirGrade(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM itens_grade WHERE grade = :grade')->execute([':grade' => $id]);
        $pdo->prepare('DELETE FROM grades WHERE id = :id')->execute([':id' => $id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarItensPorGrade(int $gradeId, bool $apenasAtivos = false): array
    {
        if ($gradeId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $sql = 'SELECT * FROM itens_grade WHERE grade = :grade';
        if ($apenasAtivos) {
            $sql .= " AND ativo = 'Sim' ORDER BY id ASC";
        } else {
            $sql .= ' ORDER BY id DESC';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':grade' => $gradeId]);

        return $stmt->fetchAll();
    }

    public function criarItem(int $produtoId, int $gradeId, string $texto, float $valor, int $limite): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO itens_grade (produto, grade, texto, valor, limite, ativo)
             VALUES (:produto, :grade, :texto, :valor, :limite, 'Sim')
             RETURNING id"
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':grade' => $gradeId,
            ':texto' => mb_substr($texto, 0, 70),
            ':valor' => round($valor, 2),
            ':limite' => max(0, $limite),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function alterarStatusItem(int $id, string $ativo): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE itens_grade SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    public function excluirItem(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM itens_grade WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function produtoTemGradesAtivas(int $produtoId): bool
    {
        if ($produtoId <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id FROM grades WHERE produto = :produto AND ativo = 'Sim' LIMIT 1");
        $stmt->execute([':produto' => $produtoId]);

        return $stmt->fetch() !== false;
    }
}
