<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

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
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM grades WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Retorna as grades ativas de um produto já com seus itens ativos carregados (sem N+1).
     *
     * @return list<array<string, mixed>>
     */
    public function listarAtivasComItensPorProduto(int $produtoId): array
    {
        $grades = $this->listarPorProduto($produtoId, true);
        if ($grades === []) {
            return [];
        }

        $gradeIds = array_map(static fn(array $g): int => (int) ($g['id'] ?? 0), $grades);
        $placeholders = implode(',', array_fill(0, count($gradeIds), '?'));
        $pdo = Database::connection();
        $stmtItens = $pdo->prepare(
            "SELECT * FROM itens_grade WHERE grade IN ({$placeholders}) AND ativo = 'Sim' ORDER BY id ASC"
        );
        $stmtItens->execute($gradeIds);

        $itensPorGrade = [];
        foreach ($stmtItens->fetchAll() as $item) {
            $item['valor'] = (float) ($item['valor'] ?? 0);
            $item['valor_formatado'] = Variacao::formatarValor($item['valor']);
            $itensPorGrade[(int) ($item['grade'] ?? 0)][] = $item;
        }

        foreach ($grades as &$grade) {
            $gradeId = (int) ($grade['id'] ?? 0);
            $grade['itens'] = $itensPorGrade[$gradeId] ?? [];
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
        string $nomeComprovante,
        string $adicional = 'Não'
    ): int {
        $pdo = Database::connection();
        $ehAdicional = $adicional === 'Sim' ? 'Sim' : 'Não';
        $stmt = $pdo->prepare(
            "INSERT INTO grades (produto, tipo_item, valor_item, texto, limite, ativo, nome_comprovante, adicional)
             VALUES (:produto, :tipo_item, :valor_item, :texto, :limite, 'Sim', :nome_comprovante, :adicional)
             RETURNING id"
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':tipo_item' => mb_substr($tipoItem, 0, 30),
            ':valor_item' => mb_substr($valorItem, 0, 30),
            ':texto' => mb_substr($texto, 0, 70),
            ':limite' => max(0, $limite),
            ':nome_comprovante' => mb_substr($nomeComprovante, 0, 70),
            ':adicional' => $ehAdicional,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function atualizarGrade(
        int $id,
        string $tipoItem,
        string $valorItem,
        string $texto,
        int $limite,
        string $nomeComprovante,
        string $adicional = 'Não'
    ): void {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $ehAdicional = $adicional === 'Sim' ? 'Sim' : 'Não';
        $stmt = $pdo->prepare(
            'UPDATE grades
             SET tipo_item = :tipo_item,
                 valor_item = :valor_item,
                 texto = :texto,
                 limite = :limite,
                 nome_comprovante = :nome_comprovante,
                 adicional = :adicional
             WHERE id = :id'
        );
        $stmt->execute([
            ':tipo_item' => mb_substr($tipoItem, 0, 30),
            ':valor_item' => mb_substr($valorItem, 0, 30),
            ':texto' => mb_substr($texto, 0, 70),
            ':limite' => max(0, $limite),
            ':nome_comprovante' => mb_substr($nomeComprovante, 0, 70),
            ':adicional' => $ehAdicional,
            ':id' => $id,
        ]);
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
        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM itens_grade WHERE grade = :grade')->execute([':grade' => $id]);
            $pdo->prepare('DELETE FROM grades WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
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

    public function criarItem(
        int $produtoId,
        int $gradeId,
        string $texto,
        float $valor,
        int $limite,
        int $adicionalId = 0
    ): int {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO itens_grade (produto, grade, texto, valor, limite, ativo, adicional)
             VALUES (:produto, :grade, :texto, :valor, :limite, 'Sim', :adicional)
             RETURNING id"
        );
        $stmt->execute([
            ':produto' => $produtoId,
            ':grade' => $gradeId,
            ':texto' => mb_substr($texto, 0, 70),
            ':valor' => round($valor, 2),
            ':limite' => max(0, $limite),
            ':adicional' => max(0, $adicionalId),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function atualizarItem(
        int $id,
        string $texto,
        float $valor,
        int $limite,
        int $adicionalId = 0
    ): void {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE itens_grade
             SET texto = :texto,
                 valor = :valor,
                 limite = :limite,
                 adicional = :adicional
             WHERE id = :id'
        );
        $stmt->execute([
            ':texto' => mb_substr($texto, 0, 70),
            ':valor' => round($valor, 2),
            ':limite' => max(0, $limite),
            ':adicional' => max(0, $adicionalId),
            ':id' => $id,
        ]);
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
