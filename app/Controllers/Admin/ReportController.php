<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ReportController extends BaseController
{
    public function index()
    {
        $period = $this->period();
        $loans = $this->loanReport($period['from'], $period['to']);
        $fines = $this->fineReport($period['from'], $period['to']);

        return view('admin/reports', [
            'title' => 'Laporan Peminjaman dan Denda',
            'from' => $period['from'],
            'to' => $period['to'],
            'loans' => $loans,
            'fines' => $fines,
        ]);
    }

    public function export(string $type)
    {
        $period = $this->period();

        if ($type === 'loans') {
            $rows = $this->loanReport($period['from'], $period['to']);
            $headers = ['Nama Peminjam', 'NIM', 'Kode Buku', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status'];
            $csvRows = [];
            foreach ($rows as $row) {
                $csvRows[] = [
                    $row['nama_peminjam'],
                    $row['nim'],
                    $row['kode_buku'],
                    $row['judul_buku'],
                    $row['tanggal_pinjam'],
                    $row['jatuh_tempo'],
                    $row['tanggal_kembali'] ?? '',
                    $this->loanStatusLabel((string) $row['status']),
                ];
            }
            $filename = 'laporan-peminjaman-' . $period['from'] . '-sd-' . $period['to'] . '.csv';
        } elseif ($type === 'fines') {
            $rows = $this->fineReport($period['from'], $period['to']);
            $headers = ['Nama Peminjam', 'NIM', 'Kode Buku', 'Judul Buku', 'Jumlah Denda', 'Hari Terlambat', 'Status Pembayaran', 'Tanggal Dibuat'];
            $csvRows = [];
            foreach ($rows as $row) {
                $csvRows[] = [
                    $row['nama_peminjam'],
                    $row['nim'],
                    $row['kode_buku'],
                    $row['judul_buku'],
                    (int) $row['jumlah_denda'],
                    (int) $row['hari_terlambat'],
                    $row['payment_state'] === 'lunas' ? 'Lunas' : 'Belum lunas',
                    $row['dibuat_pada'] ?? '',
                ];
            }
            $filename = 'laporan-denda-' . $period['from'] . '-sd-' . $period['to'] . '.csv';
        } else {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers, ';');
        foreach ($csvRows as $row) {
            fputcsv($stream, $row, ';');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    private function period(): array
    {
        $from = trim((string) $this->request->getGet('from'));
        $to = trim((string) $this->request->getGet('to'));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !strtotime($from)) {
            $from = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || !strtotime($to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return ['from' => $from, 'to' => $to];
    }

    private function loanReport(string $from, string $to): array
    {
        return \Config\Database::connect()
            ->table('loans')
            ->select('loans.*, users.nama AS nama_peminjam, users.nim, books.kode AS kode_buku, books.judul AS judul_buku')
            ->join('users', 'users.id = loans.pengguna_id')
            ->join('books', 'books.id = loans.buku_id')
            ->where('loans.tanggal_pinjam >=', $from)
            ->where('loans.tanggal_pinjam <=', $to)
            ->orderBy('loans.tanggal_pinjam', 'DESC')
            ->orderBy('loans.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function fineReport(string $from, string $to): array
    {
        $rows = \Config\Database::connect()
            ->table('fines')
            ->select('fines.*, loans.tanggal_pinjam, loans.jatuh_tempo, loans.tanggal_kembali, loans.pengguna_id, users.nama AS nama_peminjam, users.nim, books.kode AS kode_buku, books.judul AS judul_buku')
            ->join('loans', 'loans.id = fines.peminjaman_id')
            ->join('users', 'users.id = loans.pengguna_id')
            ->join('books', 'books.id = loans.buku_id')
            ->where('DATE(fines.dibuat_pada) >=', $from)
            ->where('DATE(fines.dibuat_pada) <=', $to)
            ->orderBy('fines.dibuat_pada', 'DESC')
            ->orderBy('fines.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['payment_state'] = \App\Models\FineModel::paymentState($row);
        }
        unset($row);

        return $rows;
    }

    private function loanStatusLabel(string $status): string
    {
        return [
            'menunggu' => 'Menunggu persetujuan',
            'dipinjam' => 'Dipinjam',
            'dikembalikan' => 'Dikembalikan',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ][$status] ?? $status;
    }
}
