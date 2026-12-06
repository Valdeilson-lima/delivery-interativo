<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Fornecedor
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM fornecedores ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarOrdenadoPorNome(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM fornecedores ORDER BY nome ASC')->fetchAll();
    }

    public function telefoneEmUso(string $telefone, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM fornecedores WHERE telefone = :telefone AND id <> :id LIMIT 1');
        $stmt->execute([
            ':telefone' => $telefone,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * @param array{nome: string, telefone: string, email: string, endereco: string, tipo_chave?: string, chave_pix?: string} $dados
     */
    public function salvar(int $id, array $dados): void
    {
        $pdo = Database::connection();
        $tipoChave = (string) ($dados['tipo_chave'] ?? '');
        $chavePix = (string) ($dados['chave_pix'] ?? '');

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO fornecedores (nome, telefone, endereco, email, data, tipo_chave, chave_pix)
                 VALUES (:nome, :telefone, :endereco, :email, CURRENT_DATE, :tipo_chave, :chave_pix)'
            );
            $stmt->execute([
                ':nome' => $dados['nome'],
                ':telefone' => $dados['telefone'],
                ':endereco' => $dados['endereco'],
                ':email' => $dados['email'],
                ':tipo_chave' => $tipoChave,
                ':chave_pix' => $chavePix,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE fornecedores SET
                nome = :nome,
                telefone = :telefone,
                endereco = :endereco,
                email = :email,
                tipo_chave = :tipo_chave,
                chave_pix = :chave_pix
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome' => $dados['nome'],
            ':telefone' => $dados['telefone'],
            ':endereco' => $dados['endereco'],
            ':email' => $dados['email'],
            ':tipo_chave' => $tipoChave,
            ':chave_pix' => $chavePix,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM fornecedores WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
