<?php

namespace App\Models;

use CodeIgniter\Model;

class FineModel extends Model
{
    protected $table            = 'fines';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'peminjaman_id', 'hari_terlambat', 'jumlah_denda', 'status_bayar',
        'midtrans_order_id', 'midtrans_snap_token', 'midtrans_redirect_url',
        'midtrans_transaction_status', 'midtrans_payment_type', 'midtrans_paid_at',
        'bukti_pembayaran', 'nama_pengirim', 'catatan_pembayaran', 'dibayar_pada',
        'catatan_admin', 'diverifikasi_oleh', 'diverifikasi_pada',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'dibuat_pada';
    protected $updatedField     = '';

    public function getFinesDetail(?int $userId = null): array
    {
        $builder = $this->select(
            'fines.*, loans.pengguna_id, loans.jatuh_tempo AS tenggat, loans.tanggal_kembali, ' .
            'users.nama AS nama_peminjam, users.nim, users.email AS email_peminjam, ' .
            'books.judul AS judul_buku, books.kode AS kode_buku, ' .
            'COALESCE(DATEDIFF(loans.tanggal_kembali, loans.jatuh_tempo), fines.hari_terlambat) AS hari_terlambat'
        )
            ->join('loans', 'loans.id = fines.peminjaman_id')
            ->join('users', 'users.id = loans.pengguna_id')
            ->join('books', 'books.id = loans.buku_id');

        if ($userId !== null) {
            $builder->where('loans.pengguna_id', $userId);
        }

        $fines = $builder->orderBy('fines.id', 'DESC')->findAll();

        foreach ($fines as &$fine) {
            $state                 = self::paymentState($fine);
            $fine['is_overdue']    = (int) $fine['hari_terlambat'] > 0;
            $fine['payment_state'] = $state;
            $fine['status_denda']  = self::paymentStateLabel($state);
            $fine['metode_label']  = self::paymentMethodLabel((string) ($fine['midtrans_payment_type'] ?? ''));
        }
        unset($fine);

        return $fines;
    }

    public static function paymentState(array $fine): string
    {
        if (($fine['status_bayar'] ?? '') === 'lunas') {
            return 'lunas';
        }

        $trx = (string) ($fine['midtrans_transaction_status'] ?? '');

        if ($trx === 'waiting_verification') {
            return 'verifikasi';
        }

        if ($trx === 'rejected') {
            return 'ditolak';
        }

        if ($trx === 'pending' && !empty($fine['midtrans_redirect_url'])) {
            return 'pending';
        }

        if (in_array($trx, ['expire', 'cancel', 'deny', 'failure', 'failed'], true)) {
            return 'gagal';
        }

        return 'belum';
    }

    public static function paymentStateLabel(string $state): string
    {
        return [
            'belum'      => 'Belum dibayar',
            'verifikasi' => 'Menunggu verifikasi',
            'ditolak'    => 'Bukti ditolak',
            'pending'    => 'Menunggu pembayaran',
            'gagal'      => 'Pembayaran gagal',
            'lunas'      => 'Lunas',
        ][$state] ?? 'Belum dibayar';
    }

    public static function paymentMethodLabel(string $method): string
    {
        return [
            'dana_qr'       => 'QRIS',
            'qris_qr'       => 'QRIS',
            'manual_admin'  => 'Verifikasi Admin / Tunai',
            'qris'          => 'QRIS',
            'bank_transfer' => 'Transfer Bank',
        ][$method] ?? ($method !== '' ? ucwords(str_replace('_', ' ', $method)) : '');
    }
}