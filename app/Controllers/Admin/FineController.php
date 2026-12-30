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
        $members         = [];
        $menungguVerif   = 0;

        foreach ($overdue as $loan) {
            $uid = (int) $loan['pengguna_id'];
            $members[$uid] ??= $blank((string) $loan['nama_peminjam'], (string) $loan['nim']);
            $members[$uid]['pinjaman_terlambat']++;
            $members[$uid]['estimasi_denda'] += (int) $loan['estimasi_denda'];
            $members[$uid]['hari_terlama']    = max($members[$uid]['hari_terlama'], (int) $loan['hari_terlambat']);
        }

        foreach ($fines as $fine) {
            if (($fine['payment_state'] ?? '') === 'verifikasi') {
                $menungguVerif++;
            }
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
            'payment'   => config('Payment'),
            'ringkasan' => [
                'anggota'      => count($members),
                'terlambat'    => count($overdue),
                'verifikasi'   => $menungguVerif,
                'estimasi'     => array_sum(array_column($members, 'estimasi_denda')),
                'belum_bayar'  => array_sum(array_column($members, 'denda_belum_bayar')),
            ],
        ]);
    }

    /**
     * Admin memverifikasi bukti pembayaran QRIS (atau menandai lunas secara manual).
     */
    public function approve(int $id)
    {
        $fineModel = new FineModel();
        $fine      = $fineModel->find($id);

        if (!$fine) {
            return redirect()->to('/admin/fines')->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to('/admin/fines')->with('success', 'Denda ini sudah berstatus lunas.');
        }

        $now     = date('Y-m-d H:i:s');
        $catatan = trim((string) $this->request->getPost('catatan_admin'));
        $method  = !empty($fine['bukti_pembayaran']) || in_array($fine['midtrans_payment_type'] ?? '', ['dana_qr', 'qris_qr'], true)
            ? 'qris_qr'
            : 'manual_admin';

        if ($catatan === '') {
            $catatan = $method === 'qris_qr'
                ? 'Pembayaran QRIS terverifikasi.'
                : 'Ditandai lunas oleh admin.';
        }

        $db = \Config\Database::connect();
        $db->table('fines')
            ->where('id', $id)
            ->where('status_bayar !=', 'lunas')
            ->update([
                'status_bayar'                => 'lunas',
                'midtrans_transaction_status' => 'settlement',
                'midtrans_payment_type'       => $method,
                'midtrans_paid_at'            => $now,
                'catatan_admin'               => mb_substr($catatan, 0, 255),
                'diverifikasi_oleh'           => (int) session()->get('user_id'),
                'diverifikasi_pada'           => $now,
            ]);

        if ($db->affectedRows() !== 1) {
            return redirect()->to('/admin/fines')->with('error', 'Status denda gagal diperbarui atau sudah lunas.');
        }

        return redirect()->to('/admin/fines')->with('success', 'Pembayaran denda berhasil diverifikasi dan ditandai Lunas.');
    }

    /**
     * Admin menolak bukti pembayaran QRIS yang tidak valid/belum sesuai.
     */
    public function reject(int $id)
    {
        $fineModel = new FineModel();
        $fine      = $fineModel->find($id);

        if (!$fine) {
            return redirect()->to('/admin/fines')->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to('/admin/fines')->with('error', 'Denda yang sudah lunas tidak dapat ditolak.');
        }

        $catatan = trim((string) $this->request->getPost('catatan_admin'));
        if ($catatan === '') {
            $catatan = 'Bukti pembayaran tidak valid atau nominal belum sesuai. Silakan unggah ulang bukti pembayaran QRIS yang jelas.';
        }

        $db = \Config\Database::connect();
        $db->table('fines')
            ->where('id', $id)
            ->where('status_bayar !=', 'lunas')
            ->update([
                'midtrans_transaction_status' => 'rejected',
                'catatan_admin'               => mb_substr($catatan, 0, 255),
                'diverifikasi_oleh'           => (int) session()->get('user_id'),
                'diverifikasi_pada'           => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to('/admin/fines')->with('success', 'Bukti pembayaran ditolak. Anggota dapat mengunggah ulang bukti pembayaran QRIS.');
    }
}
