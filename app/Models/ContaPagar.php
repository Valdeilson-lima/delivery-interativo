<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

final class ContaPagar
{
    /**
     * Lista contas a pagar (ou somente compras) filtradas por vencimento e status pago.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorPeriodo(
        string $dataInicial,
        string $dataFinal,
        string $statusPago = '',
        bool $somenteCompras = false
    ): array {
        $pdo = Database::connection();

        $where = ['p.data_venc >= :data_inicial', 'p.data_venc <= :data_final'];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusPago !== '') {
            $where[] = 'p.pago = :pago';
            $params[':pago'] = $statusPago;
        }

        if ($somenteCompras) {
            $where[] = 'p.produto <> 0';
        }

        $sql = "SELECT
                    p.*,
                    COALESCE(f.nome, 'Nenhum!') AS nome_fornecedor,
                    COALESCE(f.telefone, '') AS telefone_fornecedor,
                    COALESCE(f.tipo_chave, '') AS tipo_chave_fornecedor,
                    COALESCE(f.chave_pix, '') AS chave_pix_fornecedor,
                    COALESCE(uf.nome, 'Nenhum!') AS nome_funcionario,
                    COALESCE(uf.telefone, '') AS telefone_funcionario,
                    COALESCE(uf.tipo_chave, '') AS tipo_chave_funcionario,
                    COALESCE(uf.chave_pix, '') AS chave_pix_funcionario,
                    COALESCE(ul.nome, 'Sem Referência!') AS nome_usuario_lanc,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM pagar p
                LEFT JOIN fornecedores f ON f.id = p.pessoa
                LEFT JOIN usuarios uf ON uf.id = p.funcionario
                LEFT JOIN usuarios ul ON ul.id = p.usuario_lanc
                LEFT JOIN usuarios ub ON ub.id = p.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.pago ASC, p.data_venc ASC, p.id DESC";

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
        $stmt = $pdo->prepare('SELECT * FROM pagar WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Busca conta a pagar com o nome do destinatário (funcionário ou fornecedor) para recibo.
     *
     * @return array<string, mixed>|null
     */
    public function buscarParaRecibo(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                p.*,
                COALESCE(NULLIF(u.nome, ''), NULLIF(f.nome, ''), '') AS nome_pessoa
             FROM pagar p
             LEFT JOIN fornecedores f ON f.id = p.pessoa
             LEFT JOIN usuarios u ON u.id = p.funcionario
             WHERE p.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Insere ou atualiza uma conta a pagar (tipo 'Conta').
     *
     * @param array{
     *     descricao: string,
     *     valor: float,
     *     pessoa: int,
     *     funcionario: int,
     *     data_venc: string,
     *     data_pgto: ?string,
     *     foto: string,
     *     usuario_id: int
     * } $dados
     */
    public function salvarConta(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $dataPgto = $dados['data_pgto'] !== null && trim($dados['data_pgto']) !== '' ? trim($dados['data_pgto']) : null;
        $pago = $dataPgto !== null ? 'Sim' : 'Não';
        $usuarioBaixa = $dataPgto !== null ? $dados['usuario_id'] : 0;
        $frequencia = max(0, (int) ($dados['frequencia'] ?? 0));
        $formaPgto = mb_substr(trim((string) ($dados['forma_pgto'] ?? '')), 0, 35);
        $obs = mb_substr(trim((string) ($dados['obs'] ?? '')), 0, 255);
        $caixaId = $pago === 'Sim' ? (new Caixa())->buscarIdAbertoPorOperador((int) $dados['usuario_id']) : 0;

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO pagar (
                    descricao, tipo, valor, subtotal, data_lanc, data_venc, data_pgto, hora,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    produto, quantidade, funcionario, cliente, frequencia, forma_pgto, obs, caixa, referencia
                ) VALUES (
                    :descricao, 'Conta', :valor, :subtotal, CURRENT_DATE, :data_venc, :data_pgto, CURRENT_TIME,
                    :usuario_lanc, :usuario_baixa, :foto, :pessoa, :pago,
                    0, 0, :funcionario, 0, :frequencia, :forma_pgto, :obs, :caixa, 'Conta'
                )"
            );
            $stmt->bindValue(':descricao', $dados['descricao']);
            $stmt->bindValue(':valor', $dados['valor']);
            $stmt->bindValue(':subtotal', $dados['valor']);
            $stmt->bindValue(':data_venc', $dados['data_venc']);
            $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':usuario_lanc', $dados['usuario_id'], PDO::PARAM_INT);
            $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
            $stmt->bindValue(':foto', $dados['foto']);
            $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
            $stmt->bindValue(':pago', $pago);
            $stmt->bindValue(':funcionario', $dados['funcionario'], PDO::PARAM_INT);
            $stmt->bindValue(':frequencia', $frequencia, PDO::PARAM_INT);
            $stmt->bindValue(':forma_pgto', $formaPgto);
            $stmt->bindValue(':obs', $obs);
            $stmt->bindValue(':caixa', $caixaId, PDO::PARAM_INT);
            $stmt->execute();
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE pagar SET
                descricao = :descricao,
                valor = :valor,
                subtotal = :subtotal,
                data_venc = :data_venc,
                data_pgto = :data_pgto,
                pago = :pago,
                usuario_baixa = :usuario_baixa,
                foto = :foto,
                pessoa = :pessoa,
                funcionario = :funcionario,
                frequencia = :frequencia,
                forma_pgto = :forma_pgto,
                obs = :obs
             WHERE id = :id'
        );
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':subtotal', $dados['valor']);
        $stmt->bindValue(':data_venc', $dados['data_venc']);
        $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':pago', $pago);
        $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
        $stmt->bindValue(':foto', $dados['foto']);
        $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
        $stmt->bindValue(':funcionario', $dados['funcionario'], PDO::PARAM_INT);
        $stmt->bindValue(':frequencia', $frequencia, PDO::PARAM_INT);
        $stmt->bindValue(':forma_pgto', $formaPgto);
        $stmt->bindValue(':obs', $obs);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * Insere ou atualiza uma compra de produto, atualizando estoque e valor_compra em transação.
     *
     * @param array{
     *     produto: int,
     *     quantidade: int,
     *     valor: float,
     *     pessoa: int,
     *     data_venc: string,
     *     data_pgto: ?string,
     *     foto: string,
     *     usuario_id: int
     * } $dados
     */
    public function salvarCompra(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $dataPgto = $dados['data_pgto'] !== null && trim($dados['data_pgto']) !== '' ? trim($dados['data_pgto']) : null;
        $pago = $dataPgto !== null ? 'Sim' : 'Não';
        $usuarioBaixa = $dataPgto !== null ? $dados['usuario_id'] : 0;

        $pdo->beginTransaction();

        try {
            $stmtProd = $pdo->prepare('SELECT id, nome, estoque FROM produtos WHERE id = :id FOR UPDATE');
            $stmtProd->execute([':id' => $dados['produto']]);
            $prod = $stmtProd->fetch();

            if (!is_array($prod)) {
                throw new RuntimeException('Produto não encontrado!');
            }

            $quantidade = max(1, $dados['quantidade']);
            $descricao = 'Compra - (' . $quantidade . ') ' . (string) $prod['nome'];
            $valorUnitario = round($dados['valor'] / $quantidade, 2);

            if ($id > 0) {
                $stmtAnt = $pdo->prepare('SELECT produto, quantidade FROM pagar WHERE id = :id FOR UPDATE');
                $stmtAnt->execute([':id' => $id]);
                $anterior = $stmtAnt->fetch();

                if (is_array($anterior) && (int) $anterior['produto'] > 0) {
                    $produtoAnterior = (int) $anterior['produto'];
                    $qtdAnterior = (int) $anterior['quantidade'];
                    $stmtRev = $pdo->prepare('UPDATE produtos SET estoque = estoque - :qtd WHERE id = :id');
                    $stmtRev->execute([
                        ':qtd' => $qtdAnterior,
                        ':id' => $produtoAnterior,
                    ]);
                }
            }

            $stmtUpdProd = $pdo->prepare(
                'UPDATE produtos SET estoque = estoque + :qtd, valor_compra = :valor_compra WHERE id = :id'
            );
            $stmtUpdProd->execute([
                ':qtd' => $quantidade,
                ':valor_compra' => $valorUnitario,
                ':id' => $dados['produto'],
            ]);

            if ($id <= 0) {
                $stmt = $pdo->prepare(
                    "INSERT INTO pagar (
                        descricao, tipo, valor, data_lanc, data_venc, data_pgto,
                        usuario_lanc, usuario_baixa, foto, pessoa, pago,
                        produto, quantidade, funcionario, cliente
                    ) VALUES (
                        :descricao, 'Compra', :valor, CURRENT_DATE, :data_venc, :data_pgto,
                        :usuario_lanc, :usuario_baixa, :foto, :pessoa, :pago,
                        :produto, :quantidade, 0, 0
                    )"
                );
                $stmt->bindValue(':descricao', $descricao);
                $stmt->bindValue(':valor', $dados['valor']);
                $stmt->bindValue(':data_venc', $dados['data_venc']);
                $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $stmt->bindValue(':usuario_lanc', $dados['usuario_id'], PDO::PARAM_INT);
                $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
                $stmt->bindValue(':foto', $dados['foto']);
                $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
                $stmt->bindValue(':pago', $pago);
                $stmt->bindValue(':produto', $dados['produto'], PDO::PARAM_INT);
                $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE pagar SET
                        descricao = :descricao,
                        valor = :valor,
                        data_venc = :data_venc,
                        data_pgto = :data_pgto,
                        pago = :pago,
                        usuario_baixa = :usuario_baixa,
                        foto = :foto,
                        pessoa = :pessoa,
                        produto = :produto,
                        quantidade = :quantidade
                     WHERE id = :id'
                );
                $stmt->bindValue(':descricao', $descricao);
                $stmt->bindValue(':valor', $dados['valor']);
                $stmt->bindValue(':data_venc', $dados['data_venc']);
                $stmt->bindValue(':data_pgto', $dataPgto, $dataPgto === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $stmt->bindValue(':pago', $pago);
                $stmt->bindValue(':usuario_baixa', $usuarioBaixa, PDO::PARAM_INT);
                $stmt->bindValue(':foto', $dados['foto']);
                $stmt->bindValue(':pessoa', $dados['pessoa'], PDO::PARAM_INT);
                $stmt->bindValue(':produto', $dados['produto'], PDO::PARAM_INT);
                $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $extras
     */
    public function baixar(int $id, int $usuarioId, array $extras = []): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $iniciouTransacao = !$pdo->inTransaction();
        if ($iniciouTransacao) {
            $pdo->beginTransaction();
        }

        try {
            $stmtLock = $pdo->prepare('SELECT * FROM pagar WHERE id = :id FOR UPDATE');
            $stmtLock->execute([':id' => $id]);
            $conta = $stmtLock->fetch();
            if (!is_array($conta)) {
                if ($iniciouTransacao) {
                    $pdo->rollBack();
                }
                return;
            }

            $caixaId = (new Caixa())->buscarIdAbertoPorOperador($usuarioId);
            $valorBase = (float) ($extras['valor'] ?? $conta['valor'] ?? 0);
            $multa = max(0.0, (float) ($extras['multa'] ?? 0));
            $juros = max(0.0, (float) ($extras['juros'] ?? 0));
            $desconto = max(0.0, (float) ($extras['desconto'] ?? 0));
            $taxa = max(0.0, (float) ($extras['taxa'] ?? 0));
            $subtotal = round(max(0.0, $valorBase + $multa + $juros + $taxa - $desconto), 2);
            $formaPgto = trim((string) ($extras['forma_pgto'] ?? $conta['forma_pgto'] ?? ''));
            $dataPgto = trim((string) ($extras['data_pgto'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPgto)) {
                $dataPgto = date('Y-m-d');
            }
            $stmt = $pdo->prepare(
                "UPDATE pagar
                 SET pago = 'Sim',
                     usuario_baixa = :usuario_baixa,
                     data_pgto = :data_pgto,
                     hora = CURRENT_TIME,
                     caixa = :caixa,
                     forma_pgto = :forma_pgto,
                     multa = :multa,
                     juros = :juros,
                     desconto = :desconto,
                     taxa = :taxa,
                     subtotal = :subtotal
                 WHERE id = :id"
            );
            $stmt->execute([
                ':usuario_baixa' => $usuarioId,
                ':data_pgto' => $dataPgto,
                ':caixa' => $caixaId,
                ':forma_pgto' => mb_substr($formaPgto, 0, 35),
                ':multa' => round($multa, 2),
                ':juros' => round($juros, 2),
                ':desconto' => round($desconto, 2),
                ':taxa' => round($taxa, 2),
                ':subtotal' => $subtotal,
                ':id' => $id,
            ]);

            // Gera próxima parcela recorrente quando possui frequência > 0 (Módulo 18)
            $diasFreq = (int) ($conta['frequencia'] ?? 0);
            if ($diasFreq > 0 && (string) ($conta['pago'] ?? 'Não') !== 'Sim') {
                $proxVenc = Frequencia::calcularProximoVencimento((string) ($conta['data_venc'] ?? date('Y-m-d')), $diasFreq);
                $insProx = $pdo->prepare(
                    "INSERT INTO pagar (
                        descricao, tipo, valor, subtotal, data_lanc, data_venc,
                        usuario_lanc, usuario_baixa, foto, pessoa, pago,
                        produto, quantidade, funcionario, cliente, frequencia, forma_pgto, obs, referencia
                     ) VALUES (
                        :descricao, :tipo, :valor, :subtotal, CURRENT_DATE, :data_venc,
                        :usuario_lanc, 0, :foto, :pessoa, 'Não',
                        0, 0, :funcionario, 0, :frequencia, :forma_pgto, :obs, :referencia
                     )"
                );
                $insProx->execute([
                    ':descricao' => (string) ($conta['descricao'] ?? ''),
                    ':tipo' => (string) ($conta['tipo'] ?? 'Conta'),
                    ':valor' => round((float) ($conta['valor'] ?? 0), 2),
                    ':subtotal' => round((float) ($conta['valor'] ?? 0), 2),
                    ':data_venc' => $proxVenc,
                    ':usuario_lanc' => $usuarioId,
                    ':foto' => (string) ($conta['foto'] ?? 'sem-foto.jpg'),
                    ':pessoa' => (int) ($conta['pessoa'] ?? 0),
                    ':funcionario' => (int) ($conta['funcionario'] ?? 0),
                    ':frequencia' => $diasFreq,
                    ':forma_pgto' => (string) ($conta['forma_pgto'] ?? ''),
                    ':obs' => (string) ($conta['obs'] ?? ''),
                    ':referencia' => (string) ($conta['referencia'] ?? 'Conta'),
                ]);
            }

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Exclui uma conta/compra e estorna o estoque do produto se aplicável, retornando o registro excluído.
     *
     * @return array<string, mixed>|null
     */
    public function excluir(int $id): ?array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM pagar WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $conta = $stmt->fetch();

            if (!is_array($conta)) {
                $pdo->commit();
                return null;
            }

            $produtoId = (int) ($conta['produto'] ?? 0);
            $quantidade = (int) ($conta['quantidade'] ?? 0);

            if ($produtoId > 0) {
                $stmtUpd = $pdo->prepare(
                    'UPDATE produtos SET estoque = estoque - :qtd, valor_compra = 0 WHERE id = :produto_id'
                );
                $stmtUpd->execute([
                    ':qtd' => $quantidade,
                    ':produto_id' => $produtoId,
                ]);
            }

            $stmtDel = $pdo->prepare('DELETE FROM pagar WHERE id = :id');
            $stmtDel->execute([':id' => $id]);

            $pdo->commit();
            return $conta;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function contarVencendoHojePendentes(): int
    {
        $pdo = Database::connection();
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM pagar WHERE data_venc = CURRENT_DATE AND pago <> 'Sim'"
        )->fetchColumn();
    }

    public function totalPagoNoDia(): float
    {
        $pdo = Database::connection();
        return (float) $pdo->query(
            'SELECT COALESCE(SUM(valor), 0) FROM pagar WHERE data_pgto = CURRENT_DATE'
        )->fetchColumn();
    }

    public function totalPagoPorTipoNoPeriodo(string $tipo, string $dataInicial, string $dataFinal): float
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0)
             FROM pagar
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
     * Retorna array de 12 posições (índices 0..11) com total pago em cada mês do ano informado.
     *
     * @return list<float>
     */
    public function totaisPagosMensaisPorAno(int $ano): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT EXTRACT(MONTH FROM data_pgto)::int AS mes,
                    COALESCE(SUM(CASE WHEN subtotal > 0 THEN subtotal ELSE valor END), 0) AS total
             FROM pagar
             WHERE pago = 'Sim'
               AND data_pgto >= :inicio
               AND data_pgto <= :fim
             GROUP BY mes"
        );
        $stmt->execute([
            ':inicio' => sprintf('%04d-01-01', $ano),
            ':fim' => sprintf('%04d-12-31', $ano),
        ]);

        $totais = array_fill(0, 12, 0.0);
        foreach ($stmt->fetchAll() as $row) {
            $mes = (int) ($row['mes'] ?? 0);
            if ($mes >= 1 && $mes <= 12) {
                $totais[$mes - 1] = (float) ($row['total'] ?? 0);
            }
        }

        return $totais;
    }

    /**
     * Lista contas a pagar para o relatório de contas.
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

        $sql = 'SELECT * FROM pagar WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Lista comissões pendentes de pagamento de um funcionário/garçom (Módulo 17).
     *
     * @return list<array<string, mixed>>
     */
    public function listarComissoesPendentesPorFuncionario(int $funcionarioId): array
    {
        if ($funcionarioId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT * FROM pagar
             WHERE funcionario = :funcionario
               AND pago = 'Não'
               AND referencia = 'Comissão'
             ORDER BY id ASC"
        );
        $stmt->execute([':funcionario' => $funcionarioId]);

        return $stmt->fetchAll();
    }

    /**
     * Consolida e quita as comissões pendentes de um funcionário/garçom (Módulo 17).
     */
    public function pagarComissoesFuncionario(
        int $funcionarioId,
        float $valor,
        string $dataPgto,
        int $usuarioId
    ): void {
        if ($funcionarioId <= 0 || $valor <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $del = $pdo->prepare(
                "DELETE FROM pagar
                 WHERE funcionario = :funcionario
                   AND pago = 'Não'
                   AND referencia = 'Comissão'"
            );
            $del->execute([':funcionario' => $funcionarioId]);

            $ins = $pdo->prepare(
                "INSERT INTO pagar (
                    descricao, tipo, valor, data_lanc, data_venc, data_pgto,
                    usuario_lanc, usuario_baixa, foto, pessoa, pago,
                    produto, quantidade, funcionario, cliente, referencia
                 ) VALUES (
                    'Comissão', 'Comissão', :valor, :data_lanc, :data_venc, :data_pgto,
                    :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', 0, 'Sim',
                    0, 0, :funcionario, 0, 'Comissão'
                 )"
            );
            $ins->execute([
                ':valor' => round($valor, 2),
                ':data_lanc' => $dataPgto,
                ':data_venc' => $dataPgto,
                ':data_pgto' => $dataPgto,
                ':usuario_lanc' => $usuarioId,
                ':usuario_baixa' => $usuarioId,
                ':funcionario' => $funcionarioId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function lancarComissaoEntregador(int $entregadorId, float $valor, int $usuarioId, int $numeroPedido): void
    {
        if ($entregadorId <= 0 || $valor <= 0) {
            return;
        }

        $pdo = Database::connection();
        $valorRound = round($valor, 2);

        if ($numeroPedido > 0) {
            $stmtCheck = $pdo->prepare(
                "SELECT id, pago
                 FROM pagar
                 WHERE referencia = 'Comissão'
                   AND comissao = 'Entregador'
                   AND id_ref = :id_ref
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $stmtCheck->execute([':id_ref' => $numeroPedido]);
            $existente = $stmtCheck->fetch();
            if (is_array($existente)) {
                if ((string) ($existente['pago'] ?? 'Não') !== 'Sim') {
                    $upd = $pdo->prepare(
                        'UPDATE pagar SET funcionario = :funcionario, valor = :valor, subtotal = :subtotal WHERE id = :id'
                    );
                    $upd->execute([
                        ':funcionario' => $entregadorId,
                        ':valor' => $valorRound,
                        ':subtotal' => $valorRound,
                        ':id' => (int) $existente['id'],
                    ]);
                }
                return;
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO pagar (
                descricao, tipo, valor, subtotal, data_lanc, data_venc,
                usuario_lanc, usuario_baixa, foto, pessoa, pago,
                produto, quantidade, funcionario, cliente, referencia, id_ref, comissao
             ) VALUES (
                'Comissão Entrega', 'Comissão', :valor, :subtotal, CURRENT_DATE, CURRENT_DATE,
                :usuario_lanc, 0, 'sem-foto.jpg', 0, 'Não',
                0, 0, :funcionario, 0, 'Comissão', :id_ref, 'Entregador'
             )"
        );
        $stmt->execute([
            ':valor' => $valorRound,
            ':subtotal' => $valorRound,
            ':usuario_lanc' => $usuarioId,
            ':funcionario' => $entregadorId,
            ':id_ref' => $numeroPedido,
        ]);
    }

    /**
     * Lista comissões para as páginas Lista de Comissões e Minhas Comissões (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarComissoes(
        string $dataInicial,
        string $dataFinal,
        string $statusPago = '',
        int $funcionarioId = 0
    ): array {
        $pdo = Database::connection();
        $where = [
            "p.referencia = 'Comissão'",
            'p.data_lanc >= :data_inicial',
            'p.data_lanc <= :data_final',
        ];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($statusPago === 'Sim' || $statusPago === 'Não') {
            $where[] = 'p.pago = :pago';
            $params[':pago'] = $statusPago;
        }
        if ($funcionarioId > 0) {
            $where[] = 'p.funcionario = :funcionario';
            $params[':funcionario'] = $funcionarioId;
        }

        $sql = "SELECT
                    p.*,
                    COALESCE(uf.nome, 'Sem Funcionário') AS nome_funcionario,
                    COALESCE(uf.telefone, '') AS telefone_funcionario,
                    COALESCE(uf.chave_pix, '') AS chave_pix_funcionario,
                    COALESCE(uf.email, '') AS email_funcionario,
                    COALESCE(ul.nome, 'Nenhum!') AS nome_usuario_lanc,
                    COALESCE(ub.nome, 'Nenhum!') AS nome_usuario_baixa
                FROM pagar p
                LEFT JOIN usuarios uf ON uf.id = p.funcionario
                LEFT JOIN usuarios ul ON ul.id = p.usuario_lanc
                LEFT JOIN usuarios ub ON ub.id = p.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.pago ASC, p.data_venc ASC, p.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function baixarTodasComissoes(int $funcionarioId, string $dataInicial, string $dataFinal, int $usuarioId): int
    {
        if ($funcionarioId <= 0) {
            return 0;
        }

        $pdo = Database::connection();
        $caixaId = (new Caixa())->buscarIdAbertoPorOperador($usuarioId);
        $stmt = $pdo->prepare(
            "UPDATE pagar
             SET pago = 'Sim',
                 usuario_baixa = :usuario_baixa,
                 data_pgto = CURRENT_DATE,
                 hora = CURRENT_TIME,
                 caixa = :caixa,
                 subtotal = CASE WHEN subtotal > 0 THEN subtotal ELSE valor END
             WHERE funcionario = :funcionario
               AND referencia = 'Comissão'
               AND pago = 'Não'
               AND data_lanc >= :data_inicial
               AND data_lanc <= :data_final"
        );
        $stmt->execute([
            ':usuario_baixa' => $usuarioId,
            ':caixa' => $caixaId,
            ':funcionario' => $funcionarioId,
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ]);

        return $stmt->rowCount();
    }

    /**
     * Lista movimentações de contas a pagar para o Relatório Financeiro (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarFinanceiroRelatorio(
        string $dataInicial,
        string $dataFinal,
        string $campoData = 'data_venc',
        string $referencia = '',
        string $pago = ''
    ): array {
        $pdo = Database::connection();
        $coluna = match ($campoData) {
            'data_lanc' => 'p.data_lanc',
            'data_pgto' => 'p.data_pgto',
            default => 'p.data_venc',
        };

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final"];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago === 'Sim' || $pago === 'Não') {
            $where[] = 'p.pago = :pago';
            $params[':pago'] = $pago;
        }
        if ($referencia !== '') {
            $where[] = '(p.referencia = :ref OR p.tipo = :ref)';
            $params[':ref'] = $referencia;
        }

        $sql = "SELECT
                    p.*,
                    COALESCE(NULLIF(f.nome, ''), NULLIF(uf.nome, ''), 'Sem Referência') AS nome_pessoa,
                    COALESCE(ub.nome, 'Pendente') AS nome_usuario_baixa
                FROM pagar p
                LEFT JOIN fornecedores f ON f.id = p.pessoa
                LEFT JOIN usuarios uf ON uf.id = p.funcionario
                LEFT JOIN usuarios ub ON ub.id = p.usuario_baixa
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$coluna} ASC, p.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Agrupa despesas por fornecedor ou funcionário para o Relatório Sintético de Despesas (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarSinteticoDespesas(
        string $dataInicial,
        string $dataFinal,
        string $campoData = 'data_venc',
        string $agruparPor = 'fornecedor',
        string $pago = ''
    ): array {
        $pdo = Database::connection();
        $coluna = match ($campoData) {
            'data_lanc' => 'p.data_lanc',
            'data_pgto' => 'p.data_pgto',
            default => 'p.data_venc',
        };

        $where = ["{$coluna} >= :data_inicial", "{$coluna} <= :data_final"];
        $params = [
            ':data_inicial' => $dataInicial,
            ':data_final' => $dataFinal,
        ];

        if ($pago === 'Sim' || $pago === 'Não') {
            $where[] = 'p.pago = :pago';
            $params[':pago'] = $pago;
        }

        if ($agruparPor === 'funcionario') {
            $where[] = 'p.funcionario > 0';
            $sql = "SELECT
                        u.id,
                        u.nome,
                        COALESCE(u.chave_pix, '') AS chave_pix,
                        COUNT(p.id) AS qtd_contas,
                        COALESCE(SUM(CASE WHEN p.pago = 'Sim' AND p.subtotal > 0 THEN p.subtotal ELSE p.valor END), 0) AS total_valor,
                        COALESCE(SUM(CASE WHEN p.pago = 'Sim' THEN (CASE WHEN p.subtotal > 0 THEN p.subtotal ELSE p.valor END) ELSE 0 END), 0) AS total_pagas,
                        COALESCE(SUM(CASE WHEN p.pago <> 'Sim' THEN p.valor ELSE 0 END), 0) AS total_pendentes
                    FROM pagar p
                    INNER JOIN usuarios u ON u.id = p.funcionario
                    WHERE " . implode(' AND ', $where) . "
                    GROUP BY u.id, u.nome, u.chave_pix
                    ORDER BY total_valor DESC";
        } else {
            $where[] = 'p.pessoa > 0';
            $sql = "SELECT
                        f.id,
                        f.nome,
                        COALESCE(f.chave_pix, '') AS chave_pix,
                        COUNT(p.id) AS qtd_contas,
                        COALESCE(SUM(CASE WHEN p.pago = 'Sim' AND p.subtotal > 0 THEN p.subtotal ELSE p.valor END), 0) AS total_valor,
                        COALESCE(SUM(CASE WHEN p.pago = 'Sim' THEN (CASE WHEN p.subtotal > 0 THEN p.subtotal ELSE p.valor END) ELSE 0 END), 0) AS total_pagas,
                        COALESCE(SUM(CASE WHEN p.pago <> 'Sim' THEN p.valor ELSE 0 END), 0) AS total_pendentes
                    FROM pagar p
                    INNER JOIN fornecedores f ON f.id = p.pessoa
                    WHERE " . implode(' AND ', $where) . "
                    GROUP BY f.id, f.nome, f.chave_pix
                    ORDER BY total_valor DESC";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
