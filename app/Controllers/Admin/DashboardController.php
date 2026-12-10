<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookModel;
use App\Models\LoanModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $bookModel = new BookModel();
        $loanModel = new LoanModel();
        $userModel = new UserModel();
        $configPerpus = config('Perpustakaan');
        $overdueLoans = $loanModel->getOverdueLoans(null, $configPerpus->tarifDendaPerHari);

        foreach ($overdueLoans as &$loan) {
            $loan['nama'] = $loan['nama_peminjam'];
            $loan['judul'] = $loan['judul_buku'];
            $loan['jumlah_denda'] = (int) $loan['hari_terlambat'] * $configPerpus->tarifDendaPerHari;
        }
        unset($loan);

        return view('layouts/dashboard', [
            'title' => 'Dashboard Perpustakaan',
            'total_buku' => $bookModel->countAll(),
            'buku_dipinjam' => $loanModel->where('status', 'dipinjam')->countAllResults(),
            'total_anggota' => $userModel->where('peran', 'anggota')->countAllResults(),
            'pinjaman_terlambat' => count($overdueLoans),
            'daftar_terlambat' => $overdueLoans,
            'tarif_denda_per_hari' => $configPerpus->tarifDendaPerHari,
        ]);
    }
}