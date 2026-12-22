<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\FineModel;
use App\Models\LoanModel;

class FineController extends BaseController
{
    public function index()
    {
        $tarif   = (int) config('Perpustakaan')->tarifDendaPerHari;
        $overdue = (new LoanModel())->getOverdueLoans(null, $tarif);   // terlambat, belum dikembalikan
        $fines   = (new FineModel())->getFinesDetail();                // denda tercatat

        $blank = static fn (string $nama, string $nim): array => [
            'nama'               => $nama,
            'nim'                => $nim,
            'pinjaman_terlambat' => 0,
            'hari_terlama'       => 0,
            'estimasi_denda'     => 0,
            'denda_belum_bayar'  => 0,
            'denda_tercatat'     => 0,
            'total'              => 0,
        ];

        // Ringkasan per anggota: gabungan estimasi berjalan + denda tercatat yang belum lunas
        $members = [];

        foreach ($overdue as $loan) {
            $uid = (int) $loan['pengguna_id'];
            $members[$uid] ??= $blank((string) $loan['nama_peminjam'], (string) $loan['nim']);
            $members[$uid]['pinjaman_terlambat']++;
            $members[$uid]['estimasi_denda'] += (int) $loan['estimasi_denda'];
            $members[$uid]['hari_terlama']    = max($members[$uid]['hari_terlama'], (int) $loan['hari_terlambat']);
        }

        foreach ($fines as $fine) {
            if ($fine['status_bayar'] === 'lunas') {
                continue;
            }
            $uid = (int) $fine['pengguna_id'];
            $members[$uid] ??= $blank((string) $fine['nama_peminjam'], (string) $fine['nim']);
            $members[$uid]['denda_tercatat']++;
            $members[$uid]['denda_belum_bayar'] += (int) $fine['jumlah_denda'];
        }

        foreach ($members as &$m) {
            $m['total'] = $m['estimasi_denda'] + $m['denda_belum_bayar'];
        }
        unset($m);

        uasort($members, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return view('admin/fines', [
            'title'     => 'Manajemen Denda & Keterlambatan',
            'members'   => array_values($members),
            'overdue'   => $overdue,
            'fines'     => $fines,
            'tarif'     => $tarif,
            'ringkasan' => [
                'anggota'     => count($members),
                'terlambat'   => count($overdue),
                'estimasi'    => array_sum(array_column($members, 'estimasi_denda')),
                'belum_bayar' => array_sum(array_column($members, 'denda_belum_bayar')),
            ],
        ]);
    }
}