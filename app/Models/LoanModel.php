<?php

namespace App\Models;

use CodeIgniter\Model;

class LoanModel extends Model
{
    protected $table            = 'loans';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'pengguna_id', 'buku_id', 'tanggal_pinjam', 'jatuh_tempo',
        'tanggal_kembali', 'jumlah_perpanjangan', 'status', 'notifikasi_baru'
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'dibuat_pada';
    protected $updatedField     = 'diperbarui_pada';

    public function getLoansWithRelations(?int $userId = null, ?string $status = null): array
    {
        $builder = $this->select('loans.*, users.nama AS nama_peminjam, users.nim, users.jenis_anggota, books.kode AS kode_buku, books.judul AS judul_buku, fines.jumlah_denda, fines.status_bayar')
                        ->join('users', 'users.id = loans.pengguna_id')
                        ->join('books', 'books.id = loans.buku_id')
                        ->join('fines', 'fines.peminjaman_id = loans.id', 'left');

        if ($userId !== null) {
            $builder->where('loans.pengguna_id', $userId);
        }

        if ($status !== null) {
            $builder->where('loans.status', $status);
        }

        return $builder->orderBy('loans.id', 'DESC')->findAll();
    }

    // Query Peminjaman Terlambat (UC-04: jatuh_tempo < hari ini, tanggal_kembali NULL, status = 'dipinjam')
    public function getOverdueLoans(?int $userId = null, int $tarifPerHari = 1000): array
    {
        $today = date('Y-m-d');
        $builder = $this->select("loans.*, users.nama AS nama_peminjam, users.nim, books.kode AS kode_buku, books.judul AS judul_buku, DATEDIFF('{$today}', loans.jatuh_tempo) AS hari_terlambat, (DATEDIFF('{$today}', loans.jatuh_tempo) * {$tarifPerHari}) AS estimasi_denda")
                        ->join('users', 'users.id = loans.pengguna_id')
                        ->join('books', 'books.id = loans.buku_id')
                        ->where('loans.status', 'dipinjam')
                        ->where('loans.tanggal_kembali IS NULL', null, false)
                        ->where('loans.jatuh_tempo <', $today);

        if ($userId !== null) {
            $builder->where('loans.pengguna_id', $userId);
        }

        return $builder->orderBy('loans.jatuh_tempo', 'ASC')->findAll();
    }
}