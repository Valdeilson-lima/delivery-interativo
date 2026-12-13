<?php

declare(strict_types=1);

namespace App\Services;

final class WhatsAppService
{
    public function enviarTexto(
        string $instancia,
        string $token,
        string $telefoneWhats,
        string $mensagem,
        string $seletorApi = 'menuia'
    ): void {
        $instancia = trim($instancia);
        $token = trim($token);
        $telefoneWhats = trim($telefoneWhats);
        if ($instancia === '' || $token === '' || $telefoneWhats === '' || trim($mensagem) === '') {
            return;
        }

        if ($seletorApi === 'menuia') {
            $mensagemMenuia = str_replace('%0A', "\n", $mensagem);
            $url = 'https://chatbot.menuia.com/api/create-message';
            $data = [
                'appkey' => $token,
                'authkey' => $instancia,
                'to' => $telefoneWhats,
                'message' => $mensagemMenuia,
                'sandbox' => 'false',
            ];
        } else {
            $url = 'http://api.wordmensagens.com.br/send-text';
            $data = [
                'instance' => $instancia,
                'to' => $telefoneWhats,
                'token' => $token,
                'message' => $mensagem,
            ];
        }

        $options = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($data),
                'timeout' => 5,
            ],
        ];

        $stream = stream_context_create($options);
        @file_get_contents($url, false, $stream);
    }

    public static function formatarTelefoneWhats(string $telefone): string
    {
        $digitos = preg_replace('/[ ()-]+/', '', trim($telefone)) ?? '';
        return $digitos !== '' ? '55' . $digitos : '';
    }
}
