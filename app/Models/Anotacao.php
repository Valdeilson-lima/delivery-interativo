<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Anotacao
{
    /**
     * Lista anotações visíveis para o usuário (públicas + privadas do próprio usuário).
     *
     * @return list<array<string, mixed>>
     */
    public function listarVisiveis(int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                a.*,
                COALESCE(u.nome, '') AS nome_usuario
             FROM anotacoes a
             LEFT JOIN usuarios u ON u.id = a.usuario
             WHERE a.privado <> 'Sim' OR a.usuario = :usuario
             ORDER BY a.id DESC"
        );
        $stmt->execute([':usuario' => $usuarioId]);

        return $stmt->fetchAll();
    }

    /**
     * Lista anotações marcadas para aparecer na home respeitando privacidade.
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaHome(int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                a.*,
                COALESCE(u.nome, '') AS nome_usuario
             FROM anotacoes a
             LEFT JOIN usuarios u ON u.id = a.usuario
             WHERE a.mostrar_home = 'Sim'
               AND (a.privado <> 'Sim' OR a.usuario = :usuario)
             ORDER BY a.id DESC
             LIMIT 10"
        );
        $stmt->execute([':usuario' => $usuarioId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT a.*, COALESCE(u.nome, '') AS nome_usuario
             FROM anotacoes a
             LEFT JOIN usuarios u ON u.id = a.usuario
             WHERE a.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function salvar(
        int $id,
        string $titulo,
        string $msg,
        int $usuarioId,
        string $mostrarHome,
        string $privado
    ): void {
        $pdo = Database::connection();
        $tituloLimpo = mb_substr(trim($titulo), 0, 250);
        $mostrar = $mostrarHome === 'Sim' ? 'Sim' : 'Não';
        $priv = $privado === 'Sim' ? 'Sim' : 'Não';

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO anotacoes (titulo, msg, usuario, data, mostrar_home, privado)
                 VALUES (:titulo, :msg, :usuario, CURRENT_DATE, :mostrar_home, :privado)'
            );
            $stmt->execute([
                ':titulo' => $tituloLimpo,
                ':msg' => $msg,
                ':usuario' => $usuarioId,
                ':mostrar_home' => $mostrar,
                ':privado' => $priv,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE anotacoes
             SET titulo = :titulo,
                 msg = :msg,
                 mostrar_home = :mostrar_home,
                 privado = :privado
             WHERE id = :id'
        );
        $stmt->execute([
            ':titulo' => $tituloLimpo,
            ':msg' => $msg,
            ':mostrar_home' => $mostrar,
            ':privado' => $priv,
            ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM anotacoes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
