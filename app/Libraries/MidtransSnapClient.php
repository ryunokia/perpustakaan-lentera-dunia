<?php

namespace App\Libraries;

use Config\Midtrans;

class MidtransSnapClient
{
    private Midtrans $config;

    public function __construct(?Midtrans $config = null)
    {
        $this->config = $config ?? config('Midtrans');
    }

    /**
     * @param array{name: string, email: string, title: string, amount: int} $details
     * @return array{token: string, redirect_url: string}
     */
    public function createPayment(string $orderId, array $details): array
    {
        if ($this->config->serverKey === '') {
            throw new MidtransException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $response = service('curlrequest', ['timeout' => 15, 'connect_timeout' => 5])->post(
            $this->config->snapUrl(),
            [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->config->serverKey . ':'),
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'transaction_details' => [
                        'order_id'     => $orderId,
                        'gross_amount' => $details['amount'],
                    ],
                    'item_details' => [[
                        'id'       => 'fine-' . $orderId,
                        'price'    => $details['amount'],
                        'quantity' => 1,
                        'name'     => mb_substr('Denda: ' . $details['title'], 0, 50),
                    ]],
                    'customer_details' => [
                        'first_name' => $details['name'],
                        'email'      => $details['email'],
                    ],
                    'callbacks' => [
                        // Setelah selesai di Midtrans, status diperiksa lalu pengguna kembali ke Area Anggota
                        'finish' => site_url('fines/return'),
                    ],
                ],
                'http_errors' => false,
            ]
        );

        $payload = json_decode($response->getBody(), true);
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new MidtransException('Midtrans menolak pembuatan transaksi: ' . $response->getBody());
        }

        if (!is_array($payload) || empty($payload['token']) || empty($payload['redirect_url'])) {
            throw new MidtransException('Respons Midtrans tidak berisi token atau URL pembayaran.');
        }

        return [
            'token'        => (string) $payload['token'],
            'redirect_url' => (string) $payload['redirect_url'],
        ];
    }

    /**
     * Cek status transaksi langsung ke Midtrans (server-to-server).
     * Bila transaksi belum pernah dibuka pembayarannya, Midtrans membalas status_code 404
     * tanpa transaction_status.
     *
     * @return array<string, mixed>
     */
    public function transactionStatus(string $orderId): array
    {
        if ($this->config->serverKey === '') {
            throw new MidtransException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $response = service('curlrequest', ['timeout' => 15, 'connect_timeout' => 5])->get(
            $this->config->apiUrl() . '/v2/' . rawurlencode($orderId) . '/status',
            [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->config->serverKey . ':'),
                    'Accept'        => 'application/json',
                ],
                'http_errors' => false,
            ]
        );

        $payload = json_decode($response->getBody(), true);
        if (!is_array($payload)) {
            throw new MidtransException('Respons status Midtrans tidak valid.');
        }

        return $payload;
    }
}