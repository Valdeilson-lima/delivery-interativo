<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Session;
use Throwable;

final class Carrinho
{
    private const SESSION_KEY = 'sessao_usuario';

    public function obterSessao(): string
    {
        $sessao = Session::get(self::SESSION_KEY, '');
        return is_string($sessao) ? trim($sessao) : '';
    }

    public function obterOuCriarSessao(): string
    {
        $sessao = $this->obterSessao();
        if ($sessao !== '') {
            return $sessao;
        }

        $novaSessao = date('Y-m-d-H:i:s-') . random_int(0, 1500);
        Session::set(self::SESSION_KEY, $novaSessao);

        return $novaSessao;
    }

    /**
     * Retorna os itens em aberto (pedido = 0) do carrinho da sessão atual.
     *
     * @return list<array<string, mixed>>
     */
    public function listarItens(?string $sessao = null): array
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                c.*,
                COALESCE(p.nome, 'Produto') AS nome_produto,
                COALESCE(NULLIF(p.foto, ''), 'sem-foto.jpg') AS foto_produto
             FROM carrinho c
             LEFT JOIN produtos p ON p.id = c.produto
             WHERE c.sessao = :sessao AND c.pedido = 0
             ORDER BY c.id ASC"
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);
        $rows = $stmt->fetchAll();

        $tempModel = new ItemTemporario();
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $quantidade = max(1, (int) ($row['quantidade'] ?? 1));
            $totalItem = (float) ($row['total_item'] ?? 0);
            $valorUnit = $totalItem / $quantidade;
            $ingredientes = $tempModel->listarIngredientesDoCarrinho($id);
            $adicionais = $tempModel->listarAdicionaisDoCarrinho($id, $sessaoAtiva);

            $row['quantidade'] = $quantidade;
            $row['total_item'] = $totalItem;
            $row['valor_unit'] = $valorUnit;
            $row['total_item_formatado'] = Variacao::formatarValor($totalItem);
            $row['valor_unit_formatado'] = Variacao::formatarValor($valorUnit);
            $row['ingredientes_removidos'] = $ingredientes;
            $row['adicionais'] = $adicionais;
            $row['tem_adicionais'] = count($adicionais) > 0;
        }
        unset($row);

        return $rows;
    }

    /**
     * Busca os dados do cliente já associado à sessão atual no carrinho (se houver).
     *
     * @return array<string, mixed>|null
     */
    public function buscarClienteDaSessao(?string $sessao = null): ?array
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT cliente FROM carrinho WHERE sessao = :sessao AND pedido = 0 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);
        $clienteId = (int) $stmt->fetchColumn();

        if ($clienteId <= 0) {
            return null;
        }

        return (new Cliente())->buscarPorId($clienteId);
    }

    public function adicionar(
        string $sessao,
        int $clienteId,
        int $produtoId,
        int $quantidade,
        float $totalItem,
        string $obs
    ): int {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO carrinho (sessao, cliente, produto, quantidade, total_item, obs, pedido)
                 VALUES (:sessao, :cliente, :produto, :quantidade, :total_item, :obs, 0)
                 RETURNING id'
            );
            $stmt->execute([
                ':sessao' => $sessao,
                ':cliente' => $clienteId,
                ':produto' => $produtoId,
                ':quantidade' => max(1, $quantidade),
                ':total_item' => round($totalItem, 2),
                ':obs' => mb_substr(trim($obs), 0, 255),
            ]);

            $carrinhoId = (int) $stmt->fetchColumn();

            (new ItemTemporario())->vincularAoCarrinho($sessao, $produtoId, $carrinhoId);

            $pdo->commit();

            return $carrinhoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function alterarQuantidade(string $sessao, int $id, string $acao): bool
    {
        if ($sessao === '' || $id <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, quantidade, total_item FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0 LIMIT 1'
        );
        $stmt->execute([
            ':id' => $id,
            ':sessao' => $sessao,
        ]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return false;
        }

        $qtdAtual = max(1, (int) $row['quantidade']);
        $totalAtual = (float) $row['total_item'];
        $valorUnit = $totalAtual / $qtdAtual;

        $novaQtd = $acao === 'menos' ? max(1, $qtdAtual - 1) : $qtdAtual + 1;
        $novoTotal = round($novaQtd * $valorUnit, 2);

        $update = $pdo->prepare(
            'UPDATE carrinho SET quantidade = :quantidade, total_item = :total_item
             WHERE id = :id AND sessao = :sessao AND pedido = 0'
        );
        $update->execute([
            ':quantidade' => $novaQtd,
            ':total_item' => $novoTotal,
            ':id' => $id,
            ':sessao' => $sessao,
        ]);

        return true;
    }

    public function excluir(string $sessao, int $id): void
    {
        if ($sessao === '' || $id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('DELETE FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0');
            $stmt->execute([
                ':id' => $id,
                ':sessao' => $sessao,
            ]);

            (new ItemTemporario())->excluirPorCarrinho($sessao, $id);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function atualizarObservacao(string $sessao, int $id, string $obs): bool
    {
        if ($sessao === '' || $id <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE carrinho SET obs = :obs WHERE id = :id AND sessao = :sessao AND pedido = 0'
        );
        $stmt->execute([
            ':obs' => mb_substr(trim($obs), 0, 255),
            ':id' => $id,
            ':sessao' => $sessao,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function removerAdicional(string $sessao, int $tempId, int $carrinhoId): bool
    {
        if ($sessao === '' || $tempId <= 0 || $carrinhoId <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $valorAdicional = (new ItemTemporario())->excluirAdicionalDoCarrinho($sessao, $tempId, $carrinhoId);
            if ($valorAdicional === null) {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare(
                'SELECT total_item FROM carrinho WHERE id = :id AND sessao = :sessao AND pedido = 0 LIMIT 1'
            );
            $stmt->execute([
                ':id' => $carrinhoId,
                ':sessao' => $sessao,
            ]);
            $totalAtual = $stmt->fetchColumn();
            if ($totalAtual === false) {
                $pdo->rollBack();
                return false;
            }

            $novoTotal = max(0.0, round(((float) $totalAtual) - $valorAdicional, 2));
            $update = $pdo->prepare(
                'UPDATE carrinho SET total_item = :total_item WHERE id = :id AND sessao = :sessao AND pedido = 0'
            );
            $update->execute([
                ':total_item' => $novoTotal,
                ':id' => $carrinhoId,
                ':sessao' => $sessao,
            ]);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lista os itens de um pedido finalizado (para o comprovante).
     *
     * @return list<array<string, mixed>>
     */
    public function listarItensPorPedido(int $pedidoId): array
    {
        if ($pedidoId <= 0) {
            return [];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                c.*,
                COALESCE(p.nome, 'Produto') AS nome_produto
             FROM carrinho c
             LEFT JOIN produtos p ON p.id = c.produto
             WHERE c.pedido = :pedido
             ORDER BY c.id ASC"
        );
        $stmt->execute([':pedido' => $pedidoId]);
        $rows = $stmt->fetchAll();

        $tempModel = new ItemTemporario();
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $row['quantidade'] = max(1, (int) ($row['quantidade'] ?? 1));
            $row['total_item'] = (float) ($row['total_item'] ?? 0);
            $row['total_item_formatado'] = Variacao::formatarValor($row['total_item']);
            $row['adicionais'] = $tempModel->listarAdicionaisDoCarrinho($id);
            $row['ingredientes_removidos'] = $tempModel->listarIngredientesDoCarrinho($id);
        }
        unset($row);

        return $rows;
    }

    public function vincularAoPedido(string $sessao, int $pedidoId): void
    {
        if ($sessao === '' || $pedidoId <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE carrinho SET pedido = :pedido WHERE sessao = :sessao AND pedido = 0'
        );
        $stmt->execute([
            ':pedido' => $pedidoId,
            ':sessao' => $sessao,
        ]);
    }

    public function limparSessao(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    public function contarItens(?string $sessao = null): int
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return 0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM carrinho WHERE sessao = :sessao AND pedido = 0');
        $stmt->execute([':sessao' => $sessaoAtiva]);

        return (int) $stmt->fetchColumn();
    }

    public function calcularSubtotal(?string $sessao = null): float
    {
        $sessaoAtiva = $sessao ?? $this->obterSessao();
        if ($sessaoAtiva === '') {
            return 0.0;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(total_item), 0) FROM carrinho WHERE sessao = :sessao AND pedido = 0'
        );
        $stmt->execute([':sessao' => $sessaoAtiva]);

        return (float) $stmt->fetchColumn();
    }

    public function subtotalFormatado(?string $sessao = null): string
    {
        return Variacao::formatarValor($this->calcularSubtotal($sessao));
    }

    /**
     * Retorna os dados exibidos no ícone e popup do carrinho na barra de navegação.
     *
     * @return array{
     *     quantidade: int,
     *     titulo: string,
     *     mensagem: string,
     *     itens: list<array<string, mixed>>,
     *     subtotal_formatado: string
     * }
     */
    public function resumoPopup(): array
    {
        $itens = $this->listarItens();
        $quantidade = count($itens);
        $subtotal = 0.0;
        foreach ($itens as $item) {
            $subtotal += (float) ($item['total_item'] ?? 0);
        }

        $titulo = $quantidade === 1
            ? '1 Item Adicionado'
            : "{$quantidade} Itens Adicionados";

        return [
            'quantidade' => $quantidade,
            'titulo' => $titulo,
            'mensagem' => $quantidade === 0
                ? 'Seu carrinho está vazio.'
                : 'Confira os itens adicionados ao seu pedido.',
            'itens' => $itens,
            'subtotal_formatado' => Variacao::formatarValor($subtotal),
        ];
    }
}
