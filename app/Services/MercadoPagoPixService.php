<?php

declare(strict_types=1);

namespace App\Services;

final class MercadoPagoPixService
{
    private string $accessToken;

    public function __construct(?string $accessToken = null)
    {
        if ($accessToken !== null) {
            $this->accessToken = trim($accessToken);
            return;
        }

        $configFile = dirname(__DIR__, 2) . '/config/pix.php';
        $cfg = is_file($configFile) ? (array) require $configFile : [];
        $this->accessToken = trim((string) ($cfg['access_token'] ?? ''));
    }

    public function possuiToken(): bool
    {
        return $this->accessToken !== '';
    }

    /**
     * Gera um pagamento PIX no Mercado Pago e retorna QR code base64, código copia-e-cola e ID de referência.
     *
     * @return array{ok: bool, message?: string, qr_code?: string, qr_code_base64?: string, id_ref?: string}
     */
    public function gerarPix(float $valor): array
    {
        if (!$this->possuiToken()) {
            return [
                'ok' => false,
                'message' => 'Configure o Token da Api Pix no arquivo ApiConfig',
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'ok' => false,
                'message' => 'Extensão cURL não disponível no servidor.',
            ];
        }

        $dados = [
            'transaction_amount' => round($valor, 2),
            'description' => 'Venda Delivery',
            'external_reference' => '2',
            'payment_method_id' => 'pix',
            'notification_url' => 'https://google.com',
            'payer' => [
                'email' => 'teste@hotmail.com',
                'first_name' => 'User',
                'last_name' => 'Teste',
                'identification' => [
                    'type' => 'CPF',
                    'number' => '34152426764',
                ],
                'address' => [
                    'zip_code' => '06233200',
                    'street_name' => 'Av. das Nações Unidas',
                    'street_number' => '3003',
                    'neighborhood' => 'Bonfim',
                    'city' => 'Osasco',
                    'federal_unit' => 'SP',
                ],
            ],
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.mercadopago.com/v1/payments',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_TIMEOUT => 15,
            CURLOPT_POSTFIELDS => json_encode($dados, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'X-Idempotency-Key: ' . date('Y-m-d-H:i:s-') . random_int(0, 99999),
                'Authorization: Bearer ' . $this->accessToken,
            ],
        ]);
        $response = curl_exec($curl);

        if (!is_string($response) || $response === '') {
            return [
                'ok' => false,
                'message' => 'Não foi possível comunicar com a API do Mercado Pago.',
            ];
        }

        $resultado = json_decode($response);
        $qrCode = (string) ($resultado->point_of_interaction->transaction_data->qr_code ?? '');
        $qrCodeBase64 = (string) ($resultado->point_of_interaction->transaction_data->qr_code_base64 ?? '');
        $idRef = (string) ($resultado->id ?? '');

        if ($qrCode === '' || $idRef === '') {
            return [
                'ok' => false,
                'message' => 'Erro ao gerar QR Code Pix. Verifique o Token configurado.',
            ];
        }

        return [
            'ok' => true,
            'qr_code' => $qrCode,
            'qr_code_base64' => $qrCodeBase64,
            'id_ref' => $idRef,
        ];
    }

    /**
     * Consulta o status de um pagamento PIX no Mercado Pago.
     */
    public function verificarStatus(string $codigoPix): string
    {
        $codigoPix = trim($codigoPix);
        if ($codigoPix === '' || !$this->possuiToken() || !function_exists('curl_init')) {
            return '';
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.mercadopago.com/v1/payments/' . rawurlencode($codigoPix),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'X-Idempotency-Key: ' . date('Y-m-d-H:i:s-') . random_int(0, 99999),
                'Authorization: Bearer ' . $this->accessToken,
            ],
        ]);
        $response = curl_exec($curl);

        if (!is_string($response) || $response === '') {
            return '';
        }

        $resultado = json_decode($response);
        return (string) ($resultado->status ?? '');
    }
}
