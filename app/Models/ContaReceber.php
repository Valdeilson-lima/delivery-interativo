<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class ContaReceber
{
    /**
     * Lista contas a receber filtradas por vencimento e status pago.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorPeriodo(string $dataInicial, string $dataFinal, string $statusPago = ''): array
    {
        $pdo = Database::connection();

        $where = ['r.data_venc >= :data_inicial', 'r.data_venc <= :data_final'];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusPago !== '') {
            $where[] = 'r.pago = :pago';
            $params[':pago'] = $statusPago;
        }

        $sql = "SELECT
                    r.*,
                    COALESCE(c.nome, 'Nenhum!') AS nome_cliente,
                    COALESCE(c.telefone, '') AS telefone_cliente,
                    COALESCE(ul.nome, 'Sem Referência!') AS nome_usuario_lanc,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM receber r
                LEFT JOIN clientes c ON c.id = r.pessoa
                LEFT JOIN usuarios ul ON ul.id = r.usuario_lanc
                LEFT JOIN usuarios ub ON ub.id = r.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY r.pago ASC, r.data_venc ASC, r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM receber WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array{
     *     descricao: string,
     *     valor: float,
     *     pessoa: int,
     *     data_venc: string,
     *     data_pgto: ?string,
     *     foto: string,
     *     usuario_id: int
     * } $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $dataPgto = $dados['data_pgto'] !== null && trim($dados['data_pgto']) !== '' ? trim($dados['data_pgto']) : null;
        $pago = $dataPgto !== null ? 'Sim' : 'Não';
        $usuarioBaixa = $dataPgto !== null ? $dados['usuario_id'] : 0;

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO receber (
                    descricao, tipo, valor, data_lanc, data_venc, data_pgto,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    produto, quantidade, funcionario
                ) VALUES (
                    :descricao, 'Conta', :valor, CURRENT_DATE, :data_venc, :data_pgto,
                    :usuario_lanc, :usuario_baixa, :foto, :pessoa, :pago,
                    0, 0, 0
                )"
            );
            $stmt->bindValue(':descricao', $dados['descricao']);
            $stmt->bindValue(':valor', $dados['valor']);
            $stmt->bindValue(':data_venc', $dados['data_venc']);
            $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':usuario_lanc', $dados['usuario_id'], PDO::PARAM_INT);
            $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
            $stmt->bindValue(':foto', $dados['foto']);
            $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
            $stmt->bindValue(':pago', $pago);
            $stmt->execute();
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE receber SET
                descricao = :descricao,
                valor = :valor,
                data_venc = :data_venc,
                data_pgto = :data_pgto,
                pago = :pago,
                usuario_baixa = :usuario_baixa,
                foto = :foto,
                pessoa = :pessoa
             WHERE id = :id'
        );
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':data_venc', $dados['data_venc']);
        $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':pago', $pago);
        $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
        $stmt->bindValue(':foto', $dados['foto']);
        $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function baixar(int $id, int $usuarioId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "UPDATE receber SET pago = 'Sim', usuario_baixa = :usuario_baixa, data_pgto = CURRENT_DATE WHERE id = :id"
        );
        $stmt->execute([
            ':usuario_baixa' => $usuarioId,
            ':id' => $id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function excluir(int $id): ?array
    {
        $conta = $this->buscarPorId($id);
        if ($conta === null) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM receber WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $conta;
    }

    public function contarVencendoHojePendentes(): int
    {
        $pdo = Database::connection();
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM receber WHERE data_venc = CURRENT_DATE AND pago <> 'Sim'"
        )->fetchColumn();
    }

    public function totalRecebidoNoDia(): float
    {
        $pdo = Database::connection();
        return (float) $pdo->query(
            'SELECT COALESCE(SUM(valor), 0) FROM receber WHERE data_pgto = CURRENT_DATE'
        )->fetchColumn();
    }

    public function totalRecebidoPorTipoNoPeriodo(string $tipo, string $dataInicial, string $dataFinal): float
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0)
             FROM receber
             WHERE data_pgto >= :data_inicial
               AND data_pgto <= :data_final
               AND tipo = :tipo
               AND pago = 'Sim'"
        );
        $stmt->execute([
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
            ':tipo' => $tipo,
        ]);

        return (float) $stmt->fetchColumn();
    }

    /**
     * Lista contas a receber para o relatório de contas.
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaRelatorio(
        string $dataInicial,
        string $dataFinal,
        string $pago = '',
        string $campoBusca = 'data_venc'
    ): array {
        $pdo = Database::connection();
        $coluna = $campoBusca === 'data_pgto' ? 'data_pgto' : 'data_venc';

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final"];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago !== '') {
            $where[] = 'pago = :pago';
            $params[':pago'] = $pago;
        }

        $sql = 'SELECT * FROM receber WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
