<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Midtrans extends BaseConfig
{
    public string $serverKey;
    public bool $production;

    public function __construct()
    {
        parent::__construct();
        $this->serverKey  = (string) env('MIDTRANS_SERVER_KEY', '');
        $this->production = filter_var(env('MIDTRANS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function snapUrl(): string
    {
        return $this->production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    // Endpoint API untuk cek status transaksi
    public function apiUrl(): string
    {
        return $this->production
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}