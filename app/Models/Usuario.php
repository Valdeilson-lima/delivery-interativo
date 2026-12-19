<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Usuario
{
    /**
     * Retorna o algoritmo forte suportado pelo ambiente (Argon2id ou Bcrypt).
     */
    public static function algoritmoHash(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    public static function gerarHashSenha(string $senha): string
    {
        return password_hash($senha, self::algoritmoHash());
    }

    /**
     * Garante que exista ao menos um usuário Administrador cadastrado.
     */
    public function garantirAdministradorPadrao(string $emailSistema, string $telefoneSistema): void
    {
        $pdo = Database::connection();

        $stmt = $pdo->query("SELECT id FROM usuarios WHERE nivel = 'Administrador' LIMIT 1");
        if ($stmt->fetch() !== false) {
            return;
        }

        $insert = $pdo->prepare(
            'INSERT INTO usuarios (nome, email, cpf, senha_hash, nivel, ativo, data, foto, telefone)
             VALUES (:nome, :email, :cpf, :senha_hash, :nivel, :ativo, CURRENT_DATE, :foto, :telefone)'
        );

        $insert->execute([
            ':nome' => 'Administrador',
            ':email' => $emailSistema,
            ':cpf' => '000.000.000-00',
            ':senha_hash' => self::gerarHashSenha('123'),
            ':nivel' => 'Administrador',
            ':ativo' => 'Sim',
            ':foto' => 'sem-foto.jpg',
            ':telefone' => $telefoneSistema,
        ]);
    }

    /**
     * Autentica um usuário por e-mail ou CPF utilizando password_verify(),
     * realizando rehash transparente quando o algoritmo evoluir.
     *
     * @return array<string, mixed>|null
     */
    public function autenticar(string $identificador, string $senha): ?array
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare(
            'SELECT * FROM usuarios WHERE email = :email OR cpf = :cpf LIMIT 1'
        );

        $stmt->execute([
            ':email' => $identificador,
            ':cpf' => $identificador,
        ]);

        $usuario = $stmt->fetch();

        if (!is_array($usuario)) {
            return null;
        }

        $hashArmazenado = (string) ($usuario['senha_hash'] ?? '');
        if ($hashArmazenado === '' || !password_verify($senha, $hashArmazenado)) {
            return null;
        }

        if (password_needs_rehash($hashArmazenado, self::algoritmoHash())) {
            $novoHash = self::gerarHashSenha($senha);
            $this->atualizarHashSenha((int) $usuario['id'], $novoHash);
            $usuario['senha_hash'] = $novoHash;
        }

        return $usuario;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT id, nome, email, cpf, nivel, ativo, data, foto, telefone, tipo_chave, chave_pix FROM usuarios ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT id, nome, email, telefone, tipo_chave, chave_pix FROM usuarios ORDER BY nome ASC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarFuncionarios(): array
    {
        $pdo = Database::connection();
        return $pdo->query("SELECT id, nome, email, cpf, nivel, ativo, data, foto, telefone, tipo_chave, chave_pix FROM usuarios WHERE nivel <> 'Administrador' ORDER BY id DESC")->fetchAll();
    }

    /**
     * Lista garçons e atendentes ativos para abertura/fechamento de mesas (Módulo 16).
     *
     * @return list<array<string, mixed>>
     */
    public function listarGarcons(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT id, nome, nivel FROM usuarios
             WHERE nivel IN ('Garçon', 'Atendente', 'Gerente', 'Administrador')
             ORDER BY nome ASC"
        )->fetchAll();
    }

    /**
     * Lista operadores elegíveis para abertura de caixa (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarOperadoresCaixa(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT id, nome, nivel FROM usuarios
             WHERE nivel NOT IN ('Cliente', 'Entregador', 'Motoboy')
               AND COALESCE(NULLIF(acessar_painel, ''), 'Sim') <> 'Não'
             ORDER BY nome ASC"
        )->fetchAll();
    }

    /**
     * Lista gerentes e administradores para autorização de exclusão de itens de mesa (Módulo 17).
     *
     * @return list<array<string, mixed>>
     */
    public function listarGerentes(): array
    {
        $pdo = Database::connection();

        return $pdo->query(
            "SELECT id, nome, nivel FROM usuarios
             WHERE nivel IN ('Gerente', 'Administrador')
             ORDER BY nome ASC"
        )->fetchAll();
    }

    public function verificarSenhaPorId(int $usuarioId, string $senha): bool
    {
        if ($usuarioId <= 0 || $senha === '') {
            return false;
        }

        $usuario = $this->buscarPorId($usuarioId);
        if ($usuario === null) {
            return false;
        }

        $hashArmazenado = (string) ($usuario['senha_hash'] ?? '');
        if ($hashArmazenado === '') {
            return false;
        }

        return password_verify($senha, $hashArmazenado);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $usuario = $stmt->fetch();

        return is_array($usuario) ? $usuario : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorEmail(string $email): ?array
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        return is_array($usuario) ? $usuario : null;
    }

    public function emailEmUsoPorOutro(string $email, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email AND id <> :id LIMIT 1');
        $stmt->execute([
            ':email' => $email,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function cpfEmUsoPorOutro(string $cpf, int $ignorarId = 0): bool
    {
        if (trim($cpf) === '') {
            return false;
        }

        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE cpf = :cpf AND id <> :id LIMIT 1');
        $stmt->execute([
            ':cpf' => $cpf,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * Insere ou atualiza um usuário/funcionário pelo painel administrativo.
     *
     * @param array{nome: string, email: string, cpf: string, nivel: string, telefone: string, foto: string, tipo_chave?: string, chave_pix?: string} $dados
     */
    public function salvarAdmin(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $tipoChave = (string) ($dados['tipo_chave'] ?? '');
        $chavePix = (string) ($dados['chave_pix'] ?? '');

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, cpf, senha_hash, nivel, data, ativo, telefone, foto, tipo_chave, chave_pix)
                 VALUES (:nome, :email, :cpf, :senha_hash, :nivel, CURRENT_DATE, :ativo, :telefone, :foto, :tipo_chave, :chave_pix)'
            );
            $stmt->execute([
                ':nome' => $dados['nome'],
                ':email' => $dados['email'],
                ':cpf' => $dados['cpf'],
                ':senha_hash' => self::gerarHashSenha('123'),
                ':nivel' => $dados['nivel'],
                ':ativo' => 'Sim',
                ':telefone' => $dados['telefone'],
                ':foto' => $dados['foto'],
                ':tipo_chave' => $tipoChave,
                ':chave_pix' => $chavePix,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE usuarios SET
                nome = :nome,
                email = :email,
                cpf = :cpf,
                nivel = :nivel,
                telefone = :telefone,
                foto = :foto,
                tipo_chave = :tipo_chave,
                chave_pix = :chave_pix
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $dados['nome'],
            ':email' => $dados['email'],
            ':cpf' => $dados['cpf'],
            ':nivel' => $dados['nivel'],
            ':telefone' => $dados['telefone'],
            ':foto' => $dados['foto'],
            ':tipo_chave' => $tipoChave,
            ':chave_pix' => $chavePix,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function alterarStatus(int $id, string $ativo): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE usuarios SET ativo = :ativo WHERE id = :id');
        $stmt->execute([
            ':ativo' => $ativo === 'Sim' ? 'Sim' : 'Não',
            ':id' => $id,
        ]);
    }

    /**
     * Atualiza os dados do perfil do usuário autenticado.
     * A senha só é alterada se 'nova_senha' for informada.
     *
     * @param array{nome: string, email: string, cpf: string, nova_senha: string, foto: string, telefone: string} $dados
     */
    public function atualizarPerfil(int $id, array $dados): void
    {
        $pdo = Database::connection();

        if ($dados['nova_senha'] !== '') {
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET
                    nome = :nome,
                    email = :email,
                    cpf = :cpf,
                    senha_hash = :senha_hash,
                    foto = :foto,
                    telefone = :telefone
                 WHERE id = :id'
            );

            $stmt->execute([
                ':nome' => $dados['nome'],
                ':email' => $dados['email'],
                ':cpf' => $dados['cpf'],
                ':senha_hash' => self::gerarHashSenha($dados['nova_senha']),
                ':foto' => $dados['foto'],
                ':telefone' => $dados['telefone'],
                ':id' => $id,
            ]);

            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE usuarios SET
                nome = :nome,
                email = :email,
                cpf = :cpf,
                foto = :foto,
                telefone = :telefone
             WHERE id = :id'
        );

        $stmt->execute([
            ':nome' => $dados['nome'],
            ':email' => $dados['email'],
            ':cpf' => $dados['cpf'],
            ':foto' => $dados['foto'],
            ':telefone' => $dados['telefone'],
            ':id' => $id,
        ]);
    }

    /**
     * Lista usuários com nível de entregador/motoboy para seleção na tela de pedidos.
     *
     * @return list<array<string, mixed>>
     */
    public function listarEntregadores(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            "SELECT id, nome FROM usuarios
             WHERE nivel IN ('Entregador', 'Motoboy', 'Motoboys', 'Entregadores')
             ORDER BY id ASC"
        )->fetchAll();
    }

    public function atualizarSenha(int $id, string $novaSenha): void
    {
        $this->atualizarHashSenha($id, self::gerarHashSenha($novaSenha));
    }

    private function atualizarHashSenha(int $id, string $novoHash): void
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('UPDATE usuarios SET senha_hash = :senha_hash WHERE id = :id');
        $stmt->execute([
            ':senha_hash' => $novoHash,
            ':id' => $id,
        ]);
    }
}
