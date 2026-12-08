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
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'dibuat_pada';
    protected $updatedField     = '';

    public function getFinesDetail(?int $userId = null): array
    {
        $builder = $this->select(
            'fines.*, loans.pengguna_id, loans.jatuh_tempo AS tenggat, loans.tanggal_kembali, ' .
            'users.nama AS nama_peminjam, users.nim, books.judul AS judul_buku, ' .
            'DATEDIFF(loans.tanggal_kembali, loans.jatuh_tempo) AS hari_terlambat'
        )
            ->join('loans', 'loans.id = fines.peminjaman_id')
            ->join('users', 'users.id = loans.pengguna_id')
            ->join('books', 'books.id = loans.buku_id');

        if ($userId !== null) {
            $builder->where('loans.pengguna_id', $userId);
        }

        $fines = $builder->orderBy('fines.id', 'DESC')->findAll();

        foreach ($fines as &$fine) {
            $fine['is_overdue']   = (int) $fine['hari_terlambat'] > 0;
            $fine['status_denda'] = $fine['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum Dibayar';
        }
        unset($fine);

        return $fines;
    }
}