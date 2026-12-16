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

    public function salvar(
        int $id,
        string $codigo,
        float $valor,
        ?string $data = null,
        int $quantidade = 1,
        float $valorMinimo = 0.0,
        string $tipo = 'R$'
    ): void {
        $pdo = Database::connection();
        $dataVal = ($data !== null && trim($data) !== '' && trim($data) !== '0000-00-00') ? trim($data) : null;
        $qtdVal = max(0, $quantidade);
        $minVal = max(0.0, round($valorMinimo, 2));
        $tipoVal = trim($tipo) === '%' ? '%' : 'R$';

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO cupons (codigo, valor, data, quantidade, valor_minimo, tipo)
                 VALUES (:codigo, :valor, :data, :quantidade, :valor_minimo, :tipo)'
            );
            $stmt->execute([
                ':codigo' => trim($codigo),
                ':valor' => round($valor, 2),
                ':data' => $dataVal,
                ':quantidade' => $qtdVal,
                ':valor_minimo' => $minVal,
                ':tipo' => $tipoVal,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE cupons
             SET codigo = :codigo, valor = :valor, data = :data, quantidade = :quantidade, valor_minimo = :valor_minimo, tipo = :tipo
             WHERE id = :id'
        );
        $stmt->execute([
            ':codigo' => trim($codigo),
            ':valor' => round($valor, 2),
            ':data' => $dataVal,
            ':quantidade' => $qtdVal,
            ':valor_minimo' => $minVal,
            ':tipo' => $tipoVal,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM cupons WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function decrementarQuantidade(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE cupons SET quantidade = GREATEST(0, COALESCE(quantidade, 1) - 1) WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Valida um cupom (existência, data de validade, quantidade e valor mínimo) e, se válido,
     * abate 1 unidade da quantidade disponível.
     *
     * @return array{status: string, valor?: float, valor_minimo?: float}
     */
    public function aplicarPorCodigo(string $codigo, float $totalFinal): array
    {
        $cupom = $this->buscarPorCodigo($codigo);
        if ($cupom === null) {
            return ['status' => 'invalido'];
        }

        $dataAtual = date('Y-m-d');
        $dataCupom = trim((string) ($cupom['data'] ?? ''));
        if ($dataCupom !== '' && $dataCupom !== '0000-00-00') {
            if (strtotime($dataCupom) < strtotime($dataAtual)) {
                return ['status' => 'vencido'];
            }
        }

        $quantidade = (int) ($cupom['quantidade'] ?? 0);
        if ($quantidade < 1) {
            return ['status' => 'esgotado'];
        }

        $valorMinimo = (float) ($cupom['valor_minimo'] ?? 0);
        if ($valorMinimo > 0 && $totalFinal <= $valorMinimo) {
            return ['status' => 'valor_minimo', 'valor_minimo' => $valorMinimo];
        }

        $this->decrementarQuantidade((int) $cupom['id']);

        $valorRaw = (float) ($cupom['valor'] ?? 0);
        $tipo = trim((string) ($cupom['tipo'] ?? 'R$'));
        $valorDesconto = $tipo === '%'
            ? round(($valorRaw * $totalFinal) / 100, 2)
            : round($valorRaw, 2);

        return [
            'status' => 'ok',
            'valor' => $valorDesconto,
            'tipo' => $tipo,
        ];
    }
}
