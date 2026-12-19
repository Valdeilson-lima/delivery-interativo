<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Tarefa
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorDataEUsuario(string $data, int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                t.*,
                COALESCE(u.nome, '') AS nome_usuario,
                COALESCE(ul.nome, '') AS nome_usuario_lanc
             FROM tarefas t
             LEFT JOIN usuarios u ON u.id = t.usuario
             LEFT JOIN usuarios ul ON ul.id = t.usuario_lanc
             WHERE t.usuario = :usuario AND t.data = :data
             ORDER BY t.hora ASC, t.id ASC"
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':data' => $data,
        ]);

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
        $stmt = $pdo->prepare('SELECT id, usuario, usuario_lanc, data, hora, hora_mensagem, descricao, status, prioridade FROM tarefas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array{atrasadas: int, pendentes: int, hoje: int}
     */
    public function resumoUsuario(int $usuarioId, string $dataReferencia = ''): array
    {
        $pdo = Database::connection();
        $dataRef = $dataReferencia !== '' ? $dataReferencia : date('Y-m-d');

        $stmt = $pdo->prepare(
            "SELECT
                COUNT(*) FILTER (WHERE data < CURRENT_DATE OR (data = CURRENT_DATE AND hora < CURRENT_TIME)) AS atrasadas,
                COUNT(*) AS pendentes,
                COUNT(*) FILTER (WHERE data = :data) AS hoje
             FROM tarefas
             WHERE usuario = :usuario
               AND status = 'Agendada'"
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':data' => $dataRef,
        ]);
        $row = $stmt->fetch() ?: [];

        return [
            'atrasadas' => (int) ($row['atrasadas'] ?? 0),
            'pendentes' => (int) ($row['pendentes'] ?? 0),
            'hoje' => (int) ($row['hoje'] ?? 0),
        ];
    }

    /**
     * Retorna datas distintas com tarefas agendadas para marcar no calendário.
     *
     * @return list<string>
     */
    public function listarDatasAgendadas(int $usuarioId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT DISTINCT data FROM tarefas WHERE usuario = :usuario AND status = 'Agendada' ORDER BY data ASC"
        );
        $stmt->execute([':usuario' => $usuarioId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function horarioOcupado(int $usuarioId, string $data, string $hora, int $ignorarId = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id FROM tarefas
             WHERE usuario = :usuario AND data = :data AND hora = :hora AND id <> :id
             LIMIT 1'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':data' => $data,
            ':hora' => $hora,
            ':id' => $ignorarId,
        ]);

        return $stmt->fetch() !== false;
    }

    public function salvar(
        int $id,
        int $usuarioId,
        int $usuarioLanc,
        string $data,
        string $hora,
        ?string $horaMensagem,
        string $descricao,
        string $prioridade
    ): void {
        $pdo = Database::connection();
        $prioridadeValida = in_array($prioridade, ['Baixa', 'Média', 'Alta'], true) ? $prioridade : 'Baixa';
        $descLimpa = mb_substr(trim($descricao), 0, 255);
        $horaMsg = ($horaMensagem !== null && trim($horaMensagem) !== '') ? trim($horaMensagem) : null;

        if ($id <= 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO tarefas (usuario, usuario_lanc, data, hora, hora_mensagem, descricao, status, prioridade)
                 VALUES (:usuario, :usuario_lanc, :data, :hora, :hora_mensagem, :descricao, 'Agendada', :prioridade)"
            );
            $stmt->execute([
                ':usuario' => $usuarioId,
                ':usuario_lanc' => $usuarioLanc,
                ':data' => $data,
                ':hora' => $hora,
                ':hora_mensagem' => $horaMsg,
                ':descricao' => $descLimpa,
                ':prioridade' => $prioridadeValida,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE tarefas
             SET usuario = :usuario,
                 data = :data,
                 hora = :hora,
                 hora_mensagem = :hora_mensagem,
                 descricao = :descricao,
                 prioridade = :prioridade
             WHERE id = :id'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':data' => $data,
            ':hora' => $hora,
            ':hora_mensagem' => $horaMsg,
            ':descricao' => $descLimpa,
            ':prioridade' => $prioridadeValida,
            ':id' => $id,
        ]);
    }

    public function concluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE tarefas SET status = 'Concluída' WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM tarefas WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
