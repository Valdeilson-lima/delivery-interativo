<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cliente
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM clientes ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM clientes ORDER BY nome ASC')->fetchAll();
    }

    public function contarTodos(): int
    {
        $pdo = Database::connection();
        return (int) $pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorTelefone(string $telefone): ?array
    {
        $telefoneLimpo = trim($telefone);
        if ($telefoneLimpo === '') {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM clientes WHERE telefone = :telefone LIMIT 1');
        $stmt->execute([':telefone' => $telefoneLimpo]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function obterOuCriarPorTelefone(string $telefone, string $nome): int
    {
        $existente = $this->buscarPorTelefone($telefone);
        if ($existente !== null) {
            return (int) $existente['id'];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO clientes (nome, telefone, rua, numero, bairro, complemento, data)
             VALUES (:nome, :telefone, '', '', '', '', CURRENT_DATE)
             RETURNING id"
        );
        $stmt->execute([
            ':nome' => trim($nome),
            ':telefone' => trim($telefone),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function telefoneEmUso(string $telefone, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM clientes WHERE telefone = :telefone AND id <> :id LIMIT 1');
        $stmt->execute([
            ':telefone' => $telefone,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * @param array{nome: string, telefone: string, rua: string, numero: string, bairro: string, complemento: string} $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO clientes (nome, telefone, rua, bairro, numero, data, complemento)
                 VALUES (:nome, :telefone, :rua, :bairro, :numero, CURRENT_DATE, :complemento)'
            );
            $stmt->execute([
                ':nome' => $dados['nome'],
                ':telefone' => $dados['telefone'],
                ':rua' => $dados['rua'],
                ':bairro' => $dados['bairro'],
                ':numero' => $dados['numero'],
                ':complemento' => $dados['complemento'],
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE clientes SET
                nome = :nome,
                telefone = :telefone,
                rua = :rua,
                bairro = :bairro,
                numero = :numero,
                complemento = :complemento
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $dados['nome'],
            ':telefone' => $dados['telefone'],
            ':rua' => $dados['rua'],
            ':bairro' => $dados['bairro'],
            ':numero' => $dados['numero'],
            ':complemento' => $dados['complemento'],
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function atualizarEndereco(
        int $id,
        string $rua,
        string $numero,
        string $complemento,
        string $bairro,
        string $cep = '',
        string $cidade = ''
    ): void {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE clientes
             SET rua = :rua, numero = :numero, complemento = :complemento, bairro = :bairro, cep = :cep, cidade = :cidade
             WHERE id = :id'
        );
        $stmt->execute([
            ':rua' => trim($rua),
            ':numero' => trim($numero),
            ':complemento' => trim($complemento),
            ':bairro' => trim($bairro),
            ':cep' => mb_substr(trim($cep), 0, 20),
            ':cidade' => mb_substr(trim($cidade), 0, 50),
            ':id' => $id,
        ]);
    }

    /**
     * Lista todos os clientes ordenados por nome para exportação Excel (Módulo 18).
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaExcel(): array
    {
        $pdo = Database::connection();

        return $pdo->query('SELECT * FROM clientes ORDER BY nome ASC')->fetchAll();
    }
}
