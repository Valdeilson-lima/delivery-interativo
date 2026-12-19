<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Slug;
use Throwable;

final class Produto
{
    /**
     * Lista os produtos ativos de uma categoria na vitrine com resumo das variações.
     *
     * @return list<array<string, mixed>>
     */
    public function listarVitrinePorCategoria(int $categoriaId, bool $incluirNaoDelivery = false): array
    {
        $pdo = Database::connection();
        $filtroDelivery = $incluirNaoDelivery ? '' : " AND COALESCE(NULLIF(delivery, ''), 'Sim') <> 'Não'";

        $stmt = $pdo->prepare(
            "SELECT * FROM produtos WHERE categoria = :categoria AND ativo = 'Sim'{$filtroDelivery} ORDER BY id ASC"
        );
        $stmt->execute([':categoria' => $categoriaId]);
        $produtos = $stmt->fetchAll();

        if (empty($produtos)) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['id'], $produtos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtVar = $pdo->prepare(
            "SELECT * FROM variacoes WHERE produto IN ({$placeholders}) AND ativo = 'Sim' ORDER BY id ASC"
        );
        $stmtVar->execute($ids);

        $variacoesPorProduto = [];
        foreach ($stmtVar->fetchAll() as $var) {
            $variacoesPorProduto[(int) $var['produto']][] = $var;
        }

        $stmtAdc = $pdo->prepare(
            "SELECT DISTINCT produto FROM adicionais WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtAdc->execute($ids);
        $comAdicionais = array_flip(array_map('intval', $stmtAdc->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtIng = $pdo->prepare(
            "SELECT DISTINCT produto FROM ingredientes WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtIng->execute($ids);
        $comIngredientes = array_flip(array_map('intval', $stmtIng->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtGuar = $pdo->prepare(
            "SELECT DISTINCT produto FROM guarnicoes WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtGuar->execute($ids);
        $comGuarnicoes = array_flip(array_map('intval', $stmtGuar->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtGrades = $pdo->prepare(
            "SELECT DISTINCT produto FROM grades WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtGrades->execute($ids);
        $comGrades = array_flip(array_map('intval', $stmtGrades->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtVarGrades = $pdo->prepare(
            "SELECT g.produto, ig.texto, ig.valor
             FROM grades g
             INNER JOIN itens_grade ig ON ig.grade = g.id AND ig.ativo = 'Sim'
             WHERE g.produto IN ({$placeholders}) AND g.ativo = 'Sim' AND g.tipo_item = 'Variação'
             ORDER BY g.id ASC, ig.id ASC"
        );
        $stmtVarGrades->execute($ids);
        $varGradesPorProduto = [];
        foreach ($stmtVarGrades->fetchAll() as $vg) {
            $varGradesPorProduto[(int) $vg['produto']][] = $vg;
        }

        foreach ($produtos as &$p) {
            $prodId = (int) $p['id'];
            $temEstoque = (string) ($p['tem_estoque'] ?? 'Não');
            $estoque = (int) ($p['estoque'] ?? 0);
            $valorVenda = (float) ($p['valor_venda'] ?? 0);
            $valPromocional = (float) ($p['val_promocional'] ?? 0);
            $emPromocao = ((string) ($p['promocao'] ?? 'Não')) === 'Sim' && $valPromocional > 0;
            $valorEfetivo = $emPromocao ? $valPromocional : $valorVenda;
            $descontoPerc = ($emPromocao && $valorVenda > 0 && $valPromocional < $valorVenda)
                ? (int) round((($valorVenda - $valPromocional) / $valorVenda) * 100)
                : 0;

            $esgotado = $temEstoque === 'Sim' && $estoque <= 0;
            $p['esgotado'] = $esgotado;
            $p['mostrar'] = $esgotado ? 'ocultar' : '';
            $p['url'] = trim((string) ($p['url'] ?? '')) !== ''
                ? (string) $p['url']
                : Slug::gerar((string) ($p['nome'] ?? ''));
            $p['foto'] = trim((string) ($p['foto'] ?? '')) !== ''
                ? (string) $p['foto']
                : 'sem-foto.jpg';
            $p['valor_venda_formatado'] = Variacao::formatarValor($valorVenda);
            $p['val_promocional'] = $valPromocional;
            $p['val_promocional_formatado'] = Variacao::formatarValor($valPromocional);
            $p['em_promocao'] = $emPromocao;
            $p['valor_efetivo'] = $valorEfetivo;
            $p['valor_efetivo_formatado'] = Variacao::formatarValor($valorEfetivo);
            $p['valor_formatado'] = $p['valor_efetivo_formatado'];
            $p['desconto_percentual'] = $descontoPerc;

            $vars = $variacoesPorProduto[$prodId] ?? [];
            foreach ($vars as &$varItem) {
                $varItem['valor_formatado'] = Variacao::formatarValor((float) ($varItem['valor'] ?? 0));
            }
            unset($varItem);
            $p['variacoes'] = $vars;
            $p['tem_variacoes'] = !empty($vars);
            $p['tem_adicionais'] = isset($comAdicionais[$prodId]);
            $p['tem_ingredientes'] = isset($comIngredientes[$prodId]);
            $p['tem_guarnicoes'] = isset($comGuarnicoes[$prodId]);
            $p['tem_grades'] = isset($comGrades[$prodId]);
            $varGrades = $varGradesPorProduto[$prodId] ?? [];
            if (!empty($vars)) {
                $partes = [];
                foreach ($vars as $var) {
                    $sigla = (string) ($var['sigla'] ?? '');
                    $valorVarF = Variacao::formatarValor((float) ($var['valor'] ?? 0));
                    $partes[] = "({$sigla}) R$ {$valorVarF}";
                }
                $p['resumo_valores'] = implode(' / ', $partes);
            } elseif (!empty($varGrades)) {
                $partes = [];
                foreach ($varGrades as $vg) {
                    $txt = (string) ($vg['texto'] ?? '');
                    $valorVgF = Variacao::formatarValor((float) ($vg['valor'] ?? 0));
                    $partes[] = "({$txt}) R$ {$valorVgF}";
                }
                $p['resumo_valores'] = implode(' / ', $partes);
            } else {
                $p['resumo_valores'] = 'R$ ' . $p['valor_venda_formatado'];
            }
        }
        unset($p);

        return $produtos;
    }

    /**
     * Lista produtos ativos marcados como combo ou promoção para as abas da vitrine Home.
     *
     * @return list<array<string, mixed>>
     */
    public function listarVitrinePorFlag(string $flag, bool $incluirNaoDelivery = false): array
    {
        if (!in_array($flag, ['combo', 'promocao'], true)) {
            return [];
        }

        $pdo = Database::connection();
        $filtroDelivery = $incluirNaoDelivery ? '' : " AND COALESCE(NULLIF(delivery, ''), 'Sim') <> 'Não'";
        $produtos = $pdo->query(
            "SELECT * FROM produtos
             WHERE ativo = 'Sim' AND {$flag} = 'Sim'{$filtroDelivery}
             ORDER BY id ASC"
        )->fetchAll();

        if ($produtos === []) {
            return [];
        }

        $filtrados = [];
        foreach ($produtos as $p) {
            if ((string) ($p['tem_estoque'] ?? 'Não') === 'Sim' && (int) ($p['estoque'] ?? 0) <= 0) {
                continue;
            }
            $filtrados[] = $p;
        }

        if ($filtrados === []) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['id'], $filtrados);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtVar = $pdo->prepare(
            "SELECT DISTINCT produto FROM variacoes WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtVar->execute($ids);
        $comVariacoes = array_flip(array_map('intval', $stmtVar->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtAdc = $pdo->prepare(
            "SELECT DISTINCT produto FROM adicionais WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtAdc->execute($ids);
        $comAdicionais = array_flip(array_map('intval', $stmtAdc->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtGuar = $pdo->prepare(
            "SELECT DISTINCT produto FROM guarnicoes WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtGuar->execute($ids);
        $comGuarnicoes = array_flip(array_map('intval', $stmtGuar->fetchAll(\PDO::FETCH_COLUMN)));

        $stmtGrades = $pdo->prepare(
            "SELECT DISTINCT produto FROM grades WHERE produto IN ({$placeholders}) AND ativo = 'Sim'"
        );
        $stmtGrades->execute($ids);
        $comGrades = array_flip(array_map('intval', $stmtGrades->fetchAll(\PDO::FETCH_COLUMN)));

        foreach ($filtrados as &$p) {
            $prodId = (int) $p['id'];
            $slug = trim((string) ($p['url'] ?? '')) !== ''
                ? (string) $p['url']
                : Slug::gerar((string) ($p['nome'] ?? ''));

            $p['url'] = $slug;
            $p['foto'] = trim((string) ($p['foto'] ?? '')) !== '' ? (string) $p['foto'] : 'sem-foto.jpg';
            $valorVenda = (float) ($p['valor_venda'] ?? 0);
            $valPromocional = (float) ($p['val_promocional'] ?? 0);
            $emPromocao = ((string) ($p['promocao'] ?? 'Não')) === 'Sim' && $valPromocional > 0;
            $valorEfetivo = $emPromocao ? $valPromocional : $valorVenda;
            $descontoPerc = ($emPromocao && $valorVenda > 0 && $valPromocional < $valorVenda)
                ? (int) round((($valorVenda - $valPromocional) / $valorVenda) * 100)
                : 0;
            $p['valor_venda_formatado'] = Variacao::formatarValor($valorVenda);
            $p['val_promocional'] = $valPromocional;
            $p['val_promocional_formatado'] = Variacao::formatarValor($valPromocional);
            $p['em_promocao'] = $emPromocao;
            $p['valor_efetivo'] = $valorEfetivo;
            $p['valor_efetivo_formatado'] = Variacao::formatarValor($valorEfetivo);
            $p['desconto_percentual'] = $descontoPerc;
            $p['descricao_curta'] = mb_strimwidth((string) ($p['descricao'] ?? ''), 0, 70, '...', 'UTF-8');

            if (isset($comVariacoes[$prodId])) {
                $p['rota_destino'] = 'produto-' . rawurlencode($slug);
            } elseif (isset($comAdicionais[$prodId]) || isset($comGuarnicoes[$prodId])) {
                $p['rota_destino'] = 'adicionais-' . rawurlencode($slug);
            } else {
                $p['rota_destino'] = 'observacoes-' . rawurlencode($slug);
            }
        }
        unset($p);

        return $filtrados;
    }

    /**
     * Busca um produto pela URL amigável (slug), incluindo a URL da categoria pai.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorUrl(string $url, bool $apenasAtivos = true): ?array
    {
        $pdo = Database::connection();
        $sql = "SELECT
                    p.*,
                    COALESCE(c.url, '') AS url_categoria,
                    COALESCE(c.nome, '') AS nome_categoria
                 FROM produtos p
                 LEFT JOIN categorias c ON c.id = p.categoria
                 WHERE p.url = :url";
        if ($apenasAtivos) {
            $sql .= " AND p.ativo = 'Sim'";
        }
        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':url' => trim($url)]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $row['foto'] = trim((string) ($row['foto'] ?? '')) !== ''
            ? (string) $row['foto']
            : 'sem-foto.jpg';
        $valorVenda = (float) ($row['valor_venda'] ?? 0);
        $valPromocional = (float) ($row['val_promocional'] ?? 0);
        $emPromocao = ((string) ($row['promocao'] ?? 'Não')) === 'Sim' && $valPromocional > 0;
        $row['valor_venda_formatado'] = Variacao::formatarValor($valorVenda);
        $row['val_promocional'] = $valPromocional;
        $row['val_promocional_formatado'] = Variacao::formatarValor($valPromocional);
        $row['em_promocao'] = $emPromocao;
        $row['valor_efetivo'] = $emPromocao ? $valPromocional : $valorVenda;

        return $row;
    }

    /**
     * Verifica se o produto possui adicionais, ingredientes ou guarnições ativos sem carregar todas as linhas.
     */
    public function possuiPersonalizacoes(int $produtoId): bool
    {
        if ($produtoId <= 0) {
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT (
                EXISTS (SELECT 1 FROM adicionais WHERE produto = :p1 AND ativo = 'Sim')
                OR EXISTS (SELECT 1 FROM ingredientes WHERE produto = :p2 AND ativo = 'Sim')
                OR EXISTS (SELECT 1 FROM guarnicoes WHERE produto = :p3 AND ativo = 'Sim')
            ) AS possui"
        );
        $stmt->execute([
            ':p1' => $produtoId,
            ':p2' => $produtoId,
            ':p3' => $produtoId,
        ]);

        return filter_var($stmt->fetchColumn(), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Retorna o primeiro produto ativo como fallback para URLs legadas sem parâmetro.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPrimeiroAtivo(): ?array
    {
        $pdo = Database::connection();
        $row = $pdo->query(
            "SELECT
                p.*,
                COALESCE(c.url, '') AS url_categoria,
                COALESCE(c.nome, '') AS nome_categoria
             FROM produtos p
             LEFT JOIN categorias c ON c.id = p.categoria
             WHERE p.ativo = 'Sim'
             ORDER BY p.id ASC
             LIMIT 1"
        )->fetch();

        if (!is_array($row)) {
            return null;
        }

        $row['foto'] = trim((string) ($row['foto'] ?? '')) !== ''
            ? (string) $row['foto']
            : 'sem-foto.jpg';
        $valorVenda = (float) ($row['valor_venda'] ?? 0);
        $valPromocional = (float) ($row['val_promocional'] ?? 0);
        $emPromocao = ((string) ($row['promocao'] ?? 'Não')) === 'Sim' && $valPromocional > 0;
        $row['valor_venda_formatado'] = Variacao::formatarValor($valorVenda);
        $row['val_promocional'] = $valPromocional;
        $row['val_promocional_formatado'] = Variacao::formatarValor($valPromocional);
        $row['em_promocao'] = $emPromocao;
        $row['valor_efetivo'] = $emPromocao ? $valPromocional : $valorVenda;

        return $row;
    }

    /**
     * Lista todos os produtos cadastrados no PostgreSQL com o nome da categoria.
     *
     * @return list<array<string, mixed>>
     */
    public function listarAdmin(int $categoriaId = 0): array
    {
        $pdo = Database::connection();

        if ($categoriaId > 0) {
            $stmt = $pdo->prepare(
                "SELECT
                    p.*,
                    COALESCE(c.nome, 'Sem Referência!') AS nome_categoria,
                    COALESCE(c.mais_sabores, 'Não') AS mais_sabores
                 FROM produtos p
                 LEFT JOIN categorias c ON c.id = p.categoria
                 WHERE p.categoria = :categoria
                 ORDER BY p.id DESC"
            );
            $stmt->execute([':categoria' => $categoriaId]);
            return $stmt->fetchAll();
        }

        return $pdo->query(
            "SELECT
                p.*,
                COALESCE(c.nome, 'Sem Referência!') AS nome_categoria,
                COALESCE(c.mais_sabores, 'Não') AS mais_sabores
             FROM produtos p
             LEFT JOIN categorias c ON c.id = p.categoria
             ORDER BY p.id DESC"
        )->fetchAll();
    }

    /**
     * Lista todos os produtos ordenados por nome para relatórios.
     *
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT
                p.*,
                COALESCE(c.nome, 'Sem Referência!') AS nome_categoria
             FROM produtos p
             LEFT JOIN categorias c ON c.id = p.categoria
             ORDER BY p.nome ASC"
        )->fetchAll();
    }

    /**
     * Lista produtos com controle de estoque ativo cujo estoque está igual ou abaixo do nível mínimo.
     *
     * @return list<array<string, mixed>>
     */
    public function listarEstoqueBaixo(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT
                p.*,
                COALESCE(c.nome, 'Sem Referência!') AS nome_categoria
             FROM produtos p
             LEFT JOIN categorias c ON c.id = p.categoria
             WHERE p.tem_estoque = 'Sim' AND p.nivel_estoque >= p.estoque
             ORDER BY p.id DESC"
        )->fetchAll();
    }

    /**
     * Lista produtos com controle de estoque habilitado ordenados por nome (usado em Compras).
     *
     * @return list<array<string, mixed>>
     */
    public function listarComEstoqueOrdenadoPorNome(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT * FROM produtos WHERE tem_estoque = 'Sim' ORDER BY nome ASC"
        )->fetchAll();
    }

    public function contarEstoqueBaixo(): int
    {
        $pdo = Database::connection();

        return (int) $pdo->query(
            "SELECT COUNT(*) FROM produtos WHERE tem_estoque = 'Sim' AND nivel_estoque >= estoque"
        )->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function nomeEmUso(string $nome, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM produtos WHERE nome = :nome AND id <> :id LIMIT 1');
        $stmt->execute([
            ':nome' => $nome,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * @param array{
     *     nome: string,
     *     categoria: int,
     *     valor_compra: float,
     *     valor_venda: float,
     *     descricao: string,
     *     foto: string,
     *     nivel_estoque: int,
     *     tem_estoque: string,
     *     url?: string
     * } $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $url = isset($dados['url']) && trim($dados['url']) !== ''
            ? trim($dados['url'])
            : Slug::gerar($dados['nome']);
        $guarnicoes = max(0, (int) ($dados['guarnicoes'] ?? 0));
        $promocao = (($dados['promocao'] ?? 'Não') === 'Sim') ? 'Sim' : 'Não';
        $valPromocional = max(0.0, round((float) ($dados['val_promocional'] ?? 0), 2));
        $combo = (($dados['combo'] ?? 'Não') === 'Sim') ? 'Sim' : 'Não';
        $delivery = (($dados['delivery'] ?? 'Sim') === 'Não') ? 'Não' : 'Sim';
        $preparado = (($dados['preparado'] ?? 'Sim') === 'Não') ? 'Não' : 'Sim';

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO produtos (
                    nome, categoria, valor_compra, valor_venda, val_promocional, descricao,
                    foto, estoque, nivel_estoque, tem_estoque, ativo, url, guarnicoes, promocao, combo, delivery, preparado
                ) VALUES (
                    :nome, :categoria, :valor_compra, :valor_venda, :val_promocional, :descricao,
                    :foto, 0, :nivel_estoque, :tem_estoque, :ativo, :url, :guarnicoes, :promocao, :combo, :delivery, :preparado
                )'
            );
            $stmt->execute([
                ':nome' => $dados['nome'],
                ':categoria' => $dados['categoria'],
                ':valor_compra' => $dados['valor_compra'],
                ':valor_venda' => $dados['valor_venda'],
                ':val_promocional' => $valPromocional,
                ':descricao' => $dados['descricao'],
                ':foto' => $dados['foto'],
                ':nivel_estoque' => $dados['nivel_estoque'],
                ':tem_estoque' => $dados['tem_estoque'],
                ':ativo' => 'Sim',
                ':url' => $url,
                ':guarnicoes' => $guarnicoes,
                ':promocao' => $promocao,
                ':combo' => $combo,
                ':delivery' => $delivery,
                ':preparado' => $preparado,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE produtos SET
                nome = :nome,
                categoria = :categoria,
                valor_compra = :valor_compra,
                valor_venda = :valor_venda,
                val_promocional = :val_promocional,
                descricao = :descricao,
                foto = :foto,
                nivel_estoque = :nivel_estoque,
                tem_estoque = :tem_estoque,
                url = :url,
                guarnicoes = :guarnicoes,
                promocao = :promocao,
                combo = :combo,
                delivery = :delivery,
                preparado = :preparado
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $dados['nome'],
            ':categoria' => $dados['categoria'],
            ':valor_compra' => $dados['valor_compra'],
            ':valor_venda' => $dados['valor_venda'],
            ':val_promocional' => $valPromocional,
            ':descricao' => $dados['descricao'],
            ':foto' => $dados['foto'],
            ':nivel_estoque' => $dados['nivel_estoque'],
            ':tem_estoque' => $dados['tem_estoque'],
            ':url' => $url,
            ':guarnicoes' => $guarnicoes,
            ':promocao' => $promocao,
            ':combo' => $combo,
            ':delivery' => $delivery,
            ':preparado' => $preparado,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM itens_grade WHERE produto = :id OR grade IN (SELECT id FROM grades WHERE produto = :id_grade)')
                ->execute([':id' => $id, ':id_grade' => $id]);
            $pdo->prepare('DELETE FROM grades WHERE produto = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM variacoes WHERE produto = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM ingredientes WHERE produto = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM adicionais WHERE produto = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM guarnicoes WHERE produto = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM produtos WHERE id = :id')->execute([':id' => $id]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE produtos SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }
}
