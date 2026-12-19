<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Arquivo
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listarPorRegistro(string $registro, int $idReg): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM arquivos WHERE registro = :registro AND id_reg = :id_reg ORDER BY id DESC'
        );
        $stmt->execute([
            ':registro' => trim($registro),
            ':id_reg' => $idReg,
        ]);

        return $stmt->fetchAll();
    }

    public function inserir(
        string $nome,
        string $descricao,
        string $arquivo,
        string $registro,
        int $idReg,
        int $usuarioId
    ): void {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO arquivos (nome, descricao, arquivo, data_cad, registro, id_reg, usuario)
             VALUES (:nome, :descricao, :arquivo, CURRENT_DATE, :registro, :id_reg, :usuario)'
        );
        $stmt->execute([
            ':nome' => mb_substr(trim($nome), 0, 100),
            ':descricao' => mb_substr(trim($descricao), 0, 150),
            ':arquivo' => mb_substr(trim($arquivo), 0, 150),
            ':registro' => mb_substr(trim($registro), 0, 50),
            ':id_reg' => $idReg,
            ':usuario' => $usuarioId,
        ]);
    }

    public function excluir(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM arquivos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
