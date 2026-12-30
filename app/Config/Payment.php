<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Payment extends BaseConfig
{
    public string $qrisNumber;
    public string $qrisAccountType;
    public string $qrisAccountName;
    public string $qrisImage;
    public string $uploadDir;
    public int $maxUploadKb = 4096;

    /** @var list<string> */
    public array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var list<string> */
    public array $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct()
    {
        parent::__construct();

        $this->qrisNumber      = (string) env('PAYMENT_QRIS_NUMBER', '101026498760374');
        $this->qrisAccountType = (string) env('PAYMENT_QRIS_ACCOUNT_TYPE', 'QRIS • GPN');
        $this->qrisAccountName = (string) env('PAYMENT_QRIS_NAME', 'Perpustakaan Lentera Dunia');
        $this->qrisImage       = (string) env('PAYMENT_QRIS_IMAGE', 'assets/images/qris-qr-denda.png');
        $this->uploadDir       = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'bukti_denda';
    }

    public function qrisRawNumber(): string
    {
        return preg_replace('/\D+/', '', $this->qrisNumber) ?? '';
    }

    public function qrImageUrl(): string
    {
        $relative = ltrim($this->qrisImage, '/');
        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $url      = base_url($relative);

        return is_file($fullPath) ? $url . '?v=' . filemtime($fullPath) : $url;
    }

    /**
     * Daftar opsi metode pembayaran untuk validasi & dropdown konfirmasi.
     *
     * @return array<string, string>
     */
    public function methodOptions(): array
    {
        return [
            'qris_qr'   => 'QRIS',
            'dana_qr'   => 'QRIS (lama)',
        ];
    }
}
