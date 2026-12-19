<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class UsuarioPermissao
{
    /**
     * Todas as chaves de permissão conhecidas no painel.
     *
     * @var list<string>
     */
    public const CHAVES = [
        'home',
        'pedidos',
        'pedidos_esteira',
        'pedidos_mesa',
        'novo_pedido',
        'pedido_balcao',
        'caixas',
        'configuracoes',
        'usuarios',
        'funcionarios',
        'clientes',
        'fornecedores',
        'bairros',
        'cargos',
        'dias',
        'grupos',
        'acessos',
        'banner_rotativo',
        'mesas',
        'cupons',
        'adicionais',
        'formas_pgto',
        'frequencias',
        'produtos',
        'categorias',
        'estoque',
        'saidas',
        'entradas',
        'vendas',
        'lista_pedidos_mesas',
        'compras',
        'pagar',
        'receber',
        'comissoes',
        'minhas_comissoes',
        'tarefas',
        'lancar_tarefas',
        'anotacoes',
        'rel_produtos',
        'rel_vendas',
        'rel_contas',
        'rel_financeiro',
        'rel_lucro',
        'rel_sintetico_despesas',
        'rel_sintetico_receber',
        'rel_balanco',
    ];

    /**
     * @return list<int>
     */
    public function listarIdsPorUsuario(int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT permissao FROM usuarios_permissoes WHERE usuario = :usuario');
        $stmt->execute([':usuario' => $usuarioId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return list<string>
     */
    public function listarChavesPorUsuario(int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT a.chave
             FROM usuarios_permissoes up
             INNER JOIN acessos a ON a.id = up.permissao
             WHERE up.usuario = :usuario
             ORDER BY up.id ASC'
        );
        $stmt->execute([':usuario' => $usuarioId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function alternar(int $usuarioId, int $permissaoId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM usuarios_permissoes WHERE usuario = :usuario AND permissao = :permissao LIMIT 1'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':permissao' => $permissaoId,
        ]);

        if ($stmt->fetch() !== false) {
            $del = $pdo->prepare(
                'DELETE FROM usuarios_permissoes WHERE usuario = :usuario AND permissao = :permissao'
            );
            $del->execute([
                ':usuario' => $usuarioId,
                ':permissao' => $permissaoId,
            ]);
            return;
        }

        $ins = $pdo->prepare(
            'INSERT INTO usuarios_permissoes (usuario, permissao) VALUES (:usuario, :permissao)'
        );
        $ins->execute([
            ':usuario' => $usuarioId,
            ':permissao' => $permissaoId,
        ]);
    }

    public function concederTodas(int $usuarioId): void
    {
        $pdo = Database::connection();
        $this->limparTodas($usuarioId);

        $acessos = (new Acesso())->listarOrdenadoPorId();
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios_permissoes (usuario, permissao) VALUES (:usuario, :permissao)'
        );

        foreach ($acessos as $acesso) {
            $stmt->execute([
                ':usuario' => $usuarioId,
                ':permissao' => (int) $acesso['id'],
            ]);
        }
    }

    public function limparTodas(int $usuarioId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM usuarios_permissoes WHERE usuario = :usuario');
        $stmt->execute([':usuario' => $usuarioId]);
    }

    /**
     * Resolve visibilidade das páginas/menus e página inicial conforme o nível e permissões do usuário.
     *
     * @param array<string, mixed> $usuario
     * @return array{
     *   classes: array<string, string>,
     *   menus: array<string, string>,
     *   pag_inicial: string,
     *   eh_admin: bool
     * }
     */
    public function resolverVisibilidadePainel(array $usuario): array
    {
        $ehAdmin = ((string) ($usuario['nivel'] ?? '')) === 'Administrador';
        $classes = [];

        if ($ehAdmin) {
            foreach (self::CHAVES as $chave) {
                $classes[$chave] = '';
            }

            return [
                'classes' => $classes,
                'menus' => [
                    'menu_pessoas' => '',
                    'menu_cadastros' => '',
                    'menu_produtos' => '',
                    'menu_financeiro' => '',
                    'menu_relatorio' => '',
                ],
                'pag_inicial' => 'home',
                'eh_admin' => true,
            ];
        }

        foreach (self::CHAVES as $chave) {
            $classes[$chave] = 'ocultar';
        }

        $chavesUsuario = $this->listarChavesPorUsuario((int) ($usuario['id'] ?? 0));
        foreach ($chavesUsuario as $chave) {
            if (array_key_exists($chave, $classes)) {
                $classes[$chave] = '';
            }
        }

        $pagInicial = 'home';
        if ($classes['home'] !== 'ocultar') {
            $pagInicial = 'home';
        } elseif ($chavesUsuario !== []) {
            foreach ($chavesUsuario as $chave) {
                if (!str_starts_with($chave, 'rel_') && !in_array($chave, ['configuracoes', 'lancar_tarefas', 'pedido_balcao'], true)) {
                    $pagInicial = $chave;
                    break;
                }
            }
        }

        $oculto = static fn (array $lista) => !in_array('', array_map(static fn (string $k) => $classes[$k], $lista), true)
            ? 'ocultar'
            : '';

        return [
            'classes' => $classes,
            'menus' => [
                'menu_pessoas' => $oculto(['usuarios', 'funcionarios', 'clientes', 'fornecedores']),
                'menu_cadastros' => $oculto(['bairros', 'cargos', 'dias', 'grupos', 'acessos', 'banner_rotativo', 'mesas', 'cupons', 'adicionais', 'formas_pgto', 'frequencias']),
                'menu_produtos' => $oculto(['produtos', 'categorias', 'estoque', 'saidas', 'entradas']),
                'menu_financeiro' => $oculto(['compras', 'vendas', 'lista_pedidos_mesas', 'pagar', 'receber', 'comissoes']),
                'menu_relatorio' => $oculto(['rel_produtos', 'rel_lucro', 'rel_contas', 'rel_financeiro', 'rel_vendas', 'rel_sintetico_despesas', 'rel_sintetico_receber', 'rel_balanco']),
            ],
            'pag_inicial' => $pagInicial,
            'eh_admin' => false,
        ];
    }
}
