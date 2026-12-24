<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Payment extends BaseConfig
{
    public string $danaNumber;
    public string $danaAccountType;
    public string $danaAccountName;
    public string $danaQrImage;
    public string $uploadDir;
    public int $maxUploadKb = 4096;

    /** @var list<string> */
    public array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var list<string> */
    public array $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct()
    {
        parent::__construct();

        $this->danaNumber      = (string) env('PAYMENT_DANA_NUMBER', '0852 - 9359 - 7010');
        $this->danaAccountType = (string) env('PAYMENT_DANA_ACCOUNT_TYPE', 'Akun DANA • Personal');
        $this->danaAccountName = (string) env('PAYMENT_DANA_NAME', 'Perpustakaan Lentera Dunia');
        $this->danaQrImage     = (string) env('PAYMENT_DANA_QR_IMAGE', 'assets/images/dana-qr-denda.png');
        $this->uploadDir       = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'bukti_denda';
    }

    public function danaRawNumber(): string
    {
        return preg_replace('/\D+/', '', $this->danaNumber) ?? '';
    }

    public function qrImageUrl(): string
    {
        $relative = ltrim($this->danaQrImage, '/');
        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $url      = base_url($relative);

        return is_file($fullPath) ? $url . '?v=' . filemtime($fullPath) : $url;
    }

    /**
     * Daftar Virtual Account resmi DANA untuk transfer/top up dari berbagai bank.
     *
     * @return list<array{code: string, key: string, name: string, prefix: string, va: string, note: string}>
     */
    public function bankChannels(): array
    {
        $hp = $this->danaRawNumber();

        return [
            [
                'code'   => 'BCA',
                'key'    => 'dana_bca',
                'name'   => 'BCA (m-BCA / KlikBCA / ATM)',
                'prefix' => '3901',
                'va'     => '3901' . $hp,
                'note'   => 'Menu Transfer → BCA Virtual Account → masukkan nomor VA.',
            ],
            [
                'code'   => 'BRI',
                'key'    => 'dana_bri',
                'name'   => 'BRI (BRImo / ATM)',
                'prefix' => '88810',
                'va'     => '88810' . $hp,
                'note'   => 'Menu BRIVA / Dompet Digital → DANA → masukkan nomor VA.',
            ],
            [
                'code'   => 'BNI',
                'key'    => 'dana_bni',
                'name'   => 'BNI (BNI Mobile / wondr / ATM)',
                'prefix' => '8881',
                'va'     => '8881' . $hp,
                'note'   => 'Menu E-Wallet / Virtual Account Billing → masukkan nomor VA.',
            ],
            [
                'code'   => 'MANDIRI',
                'key'    => 'dana_mandiri',
                'name'   => 'Mandiri (Livin\' / ATM)',
                'prefix' => '89508',
                'va'     => '89508' . $hp,
                'note'   => 'Menu Top Up → E-Wallet → DANA (atau Multipayment) → masukkan nomor VA.',
            ],
            [
                'code'   => 'CIMB',
                'key'    => 'dana_cimb',
                'name'   => 'CIMB Niaga (OCTO Mobile / ATM)',
                'prefix' => '8059',
                'va'     => '8059' . $hp,
                'note'   => 'Menu Top Up / Transfer → Virtual Account → masukkan nomor VA.',
            ],
            [
                'code'   => 'PERMATA',
                'key'    => 'dana_permata',
                'name'   => 'BSI / Permata / Danamon / SeaBank / Jago / Bank Lain',
                'prefix' => '8528',
                'va'     => '8528' . $hp,
                'note'   => 'Transfer Antarbank → pilih Bank Permata (kode 013) → masukkan nomor VA.',
            ],
        ];
    }

    /**
     * Daftar cara transfer dari e-wallet lain ke akun DANA tujuan.
     *
     * @return list<array{key: string, name: string, target: string, target_label: string, steps: string, info: string}>
     */
    public function ewalletChannels(): array
    {
        $hp = $this->danaRawNumber();

        return [
            [
                'key'          => 'dana_gopay',
                'name'         => 'GoPay',
                'target'       => $hp,
                'target_label' => 'Nomor DANA',
                'steps'        => 'Buka GoPay → Transfer → E-Wallet → pilih DANA → masukkan nomor DANA → isi nominal & konfirmasi.',
                'info'         => 'Akun GoPay Plus. Min. transfer Rp1.000 (cek biaya admin di aplikasi).',
            ],
            [
                'key'          => 'dana_ovo',
                'name'         => 'OVO',
                'target'       => '8059' . $hp,
                'target_label' => 'VA CIMB Niaga',
                'steps'        => 'Buka OVO → Transfer → Ke Rekening Bank → pilih CIMB Niaga → tempel nomor VA 8059' . $hp . ' → isi nominal & konfirmasi.',
                'info'         => 'Akun OVO Premier. Min. transfer Rp10.000 (cek biaya admin di aplikasi).',
            ],
            [
                'key'          => 'dana_shopeepay',
                'name'         => 'ShopeePay',
                'target'       => $hp,
                'target_label' => 'Nomor DANA',
                'steps'        => 'Buka ShopeePay → Kirim Uang → E-Wallet → pilih DANA → masukkan nomor DANA (atau via Bank Permata: 8528' . $hp . ').',
                'info'         => 'Jika menu E-Wallet tidak tersedia, gunakan Transfer ke Bank Permata (VA 8528' . $hp . ').',
            ],
            [
                'key'          => 'dana_linkaja',
                'name'         => 'LinkAja / E-Wallet Lain',
                'target'       => '8528' . $hp,
                'target_label' => 'VA Bank Permata',
                'steps'        => 'Pilih menu Kirim Uang → Rekening Bank → pilih Bank Permata (013) → masukkan nomor VA 8528' . $hp . '.',
                'info'         => 'Berlaku untuk e-wallet lain yang mendukung transfer ke rekening bank.',
            ],
        ];
    }

    /**
     * Daftar opsi metode pembayaran untuk validasi & dropdown konfirmasi.
     *
     * @return array<string, string>
     */
    public function methodOptions(): array
    {
        return [
            'dana_qr'        => 'DANA (Scan QR / Sesama DANA)',
            'dana_gopay'     => 'GoPay → DANA',
            'dana_ovo'       => 'OVO → DANA (via CIMB Niaga)',
            'dana_shopeepay' => 'ShopeePay → DANA',
            'dana_linkaja'   => 'LinkAja / E-Wallet Lain → DANA',
            'dana_bca'       => 'BCA (Virtual Account) → DANA',
            'dana_bri'       => 'BRI (BRIVA) → DANA',
            'dana_bni'       => 'BNI (Virtual Account) → DANA',
            'dana_mandiri'   => 'Mandiri (Livin\' / VA) → DANA',
            'dana_cimb'      => 'CIMB Niaga → DANA',
            'dana_permata'   => 'BSI / Permata / SeaBank / Bank Lain → DANA',
            'dana_lainnya'   => 'Bank / E-Wallet Lainnya → DANA',
        ];
    }
}
