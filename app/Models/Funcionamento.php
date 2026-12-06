<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Regras de funcionamento da loja: status manual, dias fechados e horário de atendimento.
 */
final class Funcionamento
{
    /**
     * @return array{aberto: bool, motivo: string, mensagem: string, imagem: string}
     */
    public function situacao(?DateTimeImmutable $agora = null): array
    {
        $agora ??= new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
        $config = (new ConfiguracaoSistema())->obter();

        if ((string) ($config['status_estabelecimento'] ?? 'Aberto') === 'Fechado') {
            return $this->fechado('manual', (string) ($config['texto_fechamento'] ?? ''), 'Estamos Fechados!');
        }

        $diaSemana = Dia::DIAS_SEMANA[(int) $agora->format('w')];
        if ((new Dia())->estaFechado($diaSemana)) {
            return $this->fechado('dia', 'Estamos Fechados! Não funcionamos Hoje!', 'Estamos Fechados!');
        }

        if (!$this->dentroDoHorario(
            $agora->format('H:i:s'),
            (string) ($config['horario_abertura'] ?? '00:00:00'),
            (string) ($config['horario_fechamento'] ?? '00:00:00')
        )) {
            return $this->fechado('horario', (string) ($config['texto_fechamento_horario'] ?? ''), 'Estamos Fechados!');
        }

        return [
            'aberto' => true,
            'motivo' => '',
            'mensagem' => '',
            'imagem' => 'aberto.png',
        ];
    }

    /**
     * Considera horários que viram a meia-noite (ex.: 18:00 às 02:00 ou 09:00 às 00:00).
     */
    public function dentroDoHorario(string $horaAtual, string $abertura, string $fechamento): bool
    {
        $agora = $this->segundos($horaAtual);
        $inicio = $this->segundos($abertura);
        $fim = $this->segundos($fechamento);

        if ($inicio === $fim) {
            return true;
        }

        if ($inicio < $fim) {
            return $agora >= $inicio && $agora < $fim;
        }

        return $agora >= $inicio || $agora < $fim;
    }

    private function segundos(string $hora): int
    {
        $partes = array_map('intval', explode(':', trim($hora) . ':0:0'));

        return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
    }

    /**
     * @return array{aberto: bool, motivo: string, mensagem: string, imagem: string}
     */
    private function fechado(string $motivo, string $mensagem, string $padrao): array
    {
        return [
            'aberto' => false,
            'motivo' => $motivo,
            'mensagem' => trim($mensagem) !== '' ? trim($mensagem) : $padrao,
            'imagem' => 'fechado.png',
        ];
    }
}
