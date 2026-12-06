<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PasswordReset
{
    /**
     * Gera um token aleatório de uso único, armazena apenas seu hash SHA-256 no PostgreSQL
     * com validade definida em minutos, e retorna o token bruto para compor o link de redefinição.
     */
    public function criarToken(int $usuarioId, int $minutosValidade = 30): string
    {
        $pdo = Database::connection();

        // Invalida tokens anteriores ainda não utilizados para este usuário
        $delete = $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = :usuario_id AND used_at IS NULL');
        $delete->execute([':usuario_id' => $usuarioId]);

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $insert = $pdo->prepare(
            'INSERT INTO password_resets (usuario_id, token_hash, expires_at)
             VALUES (:usuario_id, :token_hash, CURRENT_TIMESTAMP + make_interval(mins => :minutos))'
        );

        $insert->execute([
            ':usuario_id' => $usuarioId,
            ':token_hash' => $tokenHash,
            ':minutos' => $minutosValidade,
        ]);

        return $token;
    }

    /**
     * Valida um token bruto e retorna o registro de redefinição caso ainda não tenha expirado nem sido usado.
     *
     * @return array<string, mixed>|null
     */
    public function buscarTokenValido(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $pdo = Database::connection();
        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare(
            'SELECT pr.id, pr.usuario_id, pr.expires_at, u.nome, u.email
             FROM password_resets pr
             INNER JOIN usuarios u ON u.id = pr.usuario_id
             WHERE pr.token_hash = :token_hash
               AND pr.used_at IS NULL
               AND pr.expires_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );

        $stmt->execute([':token_hash' => $tokenHash]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function marcarComoUsado(int $resetId): void
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([':id' => $resetId]);
    }
}
