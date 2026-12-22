<?php

namespace App\Controllers;

use App\Models\LoanModel;
use App\Models\BookModel;
use App\Models\UserModel;
use App\Models\FineModel;
use Config\Perpustakaan;

class LoanController extends BaseController
{
    protected LoanModel $loanModel;
    protected BookModel $bookModel;
    protected UserModel $userModel;
    protected FineModel $fineModel;
    protected Perpustakaan $configPerpus;

    public function __construct()
    {
        $this->loanModel    = new LoanModel();
        $this->bookModel    = new BookModel();
        $this->userModel    = new UserModel();
        $this->fineModel    = new FineModel();
        $this->configPerpus = config('Perpustakaan');
    }

    public function index()
    {
        $isAdmin = session()->get('peran') === 'admin';
        $userId  = $isAdmin ? null : (int) session()->get('user_id');
        $loans = $this->loanModel->getLoansWithRelations($userId);
        $notifications = $isAdmin ? [] : $this->consumeNotifications($userId, $loans);

        return view('loans/index', [
            'title'        => $isAdmin ? 'Kelola Peminjaman' : 'Peminjaman Saya',
            'loans'        => $loans,
            'overdueLoans' => $this->loanModel->getOverdueLoans($userId, $this->configPerpus->tarifDendaPerHari),
            'loanNotifications' => $notifications,
        ]);
    }

    // UC-03a: Pengajuan Peminjaman (Anggota / Admin)
    public function store()
    {
        $isAdmin    = session()->get('peran') === 'admin';
        $penggunaId = $isAdmin && $this->request->getPost('pengguna_id')
            ? (int) $this->request->getPost('pengguna_id')
            : (int) session()->get('user_id');
        $bukuId     = (int) $this->request->getPost('buku_id');

        $user = $this->userModel->find($penggunaId);
        $book = $this->bookModel->find($bukuId);

        if (!$user || !$book) {
            return redirect()->back()->with('error', 'Data anggota atau buku tidak valid.');
        }

        // 1. Validasi stok buku tersedia
        if ($book['stok'] < 1) {
            return redirect()->back()->with('error', 'Peminjaman ditolak: stok buku sedang habis.');
        }

        // Cegah pengajuan ganda untuk buku yang sama
        $sudahAda = $this->loanModel
            ->where('pengguna_id', $penggunaId)
            ->where('buku_id', $bukuId)
            ->whereIn('status', ['menunggu', 'dipinjam'])
            ->countAllResults();

        if ($sudahAda > 0) {
            return redirect()->back()->with('error', 'Anda sudah mengajukan atau sedang meminjam buku ini.');
        }
        

        // 2. Validasi anggota tidak memiliki pinjaman terlambat (UC-03)
        $punyaTerlambat = $this->loanModel
            ->where('pengguna_id', $penggunaId)
            ->where('status', 'dipinjam')
            ->where('tanggal_kembali IS NULL', null, false)
            ->where('jatuh_tempo <', date('Y-m-d'))
            ->countAllResults();

        if ($punyaTerlambat > 0) {
            return redirect()->back()->with('error', 'Peminjaman ditolak: Anda masih memiliki pinjaman yang melewati jatuh tempo.');
        }

        // 3. Validasi batas maksimal jumlah buku sesuai jenis_anggota (Tabel 1.2)
        $aturan      = $this->configPerpus->aturanKeanggotaan[$user['jenis_anggota']] ?? $this->configPerpus->aturanKeanggotaan['s1'];
        $pinjamAktif = $this->loanModel
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', ['menunggu', 'dipinjam'])
            ->countAllResults();

        if ($pinjamAktif >= $aturan['max_buku']) {
            return redirect()->back()->with('error', "Peminjaman ditolak: batas maksimal {$aturan['max_buku']} eksemplar untuk anggota {$aturan['label']} telah tercapai.");
        }

        $tglPinjam  = date('Y-m-d');
        $jatuhTempo = date('Y-m-d', strtotime("+{$aturan['masa_pinjam_hari']} days"));

        if (!$this->loanModel->save([
            'pengguna_id'         => $penggunaId,
            'buku_id'             => $bukuId,
            'tanggal_pinjam'      => $tglPinjam,
            'jatuh_tempo'         => $jatuhTempo,
            'jumlah_perpanjangan' => 0,
            'status'              => 'menunggu',
        ])) {
            log_message('error', 'Gagal menyimpan pengajuan pinjaman: ' . json_encode($this->loanModel->errors()));
            return redirect()->back()->with('error', 'Pengajuan peminjaman gagal disimpan. Silakan coba kembali.');
        }

        // Dari one-page ("kembali=home") kembali ke beranda; selain itu tetap ke /loans
        $tujuan = $this->request->getPost('kembali') === 'home' ? '/' : '/loans';
        return redirect()->to($tujuan)->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan Admin.');
    }

    // Membatalkan / menghapus pengajuan yang masih "menunggu"
    public function cancel(int $id)
    {
        $isAdmin = session()->get('peran') === 'admin';
        $loan    = $this->loanModel->find($id);

        if (!$loan || $loan['status'] !== 'menunggu') {
            return redirect()->back()->with('error', 'Hanya pengajuan berstatus menunggu yang dapat dibatalkan.');
        }

        if (!$isAdmin && (int) $loan['pengguna_id'] !== (int) session()->get('user_id')) {
            return redirect()->to('/loans')->with('error', 'Anda tidak dapat membatalkan pengajuan anggota lain.');
        }

        $this->loanModel->delete($id);

        return redirect()->to($isAdmin ? '/admin/transactions' : '/loans')
            ->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }

    // UC-03b & UC-03d: Admin Menyetujui Peminjaman -> Stok Berkurang Otomatis
    public function approve(int $id)
    {
        if (session()->get('peran') !== 'admin') {
            return redirect()->to('/login')->with('error', 'Aksi ini hanya dapat dilakukan oleh Admin.');
        }

        $db = \Config\Database::connect();
        $loan = $this->loanModel->find($id);
        if (!$loan) {
            return redirect()->back()->with('error', 'Status peminjaman tidak valid.');
        }

        $hasNotificationFlag = $db->fieldExists('notifikasi_baru', 'loans');
        if ($loan['status'] === 'dipinjam') {
            $alreadyApprovedUpdate = ['diperbarui_pada' => date('Y-m-d H:i:s')];
            if ($hasNotificationFlag) {
                $alreadyApprovedUpdate['notifikasi_baru'] = 1;
            }
            $db->table('loans')->where('id', $id)->update($alreadyApprovedUpdate);

            return redirect()->to('/admin/transactions')
                ->with('success', 'Peminjaman sudah disetujui. Pemberitahuan tersedia di akun anggota.');
        }

        if ($loan['status'] !== 'menunggu') {
            return redirect()->back()->with('error', 'Hanya pengajuan berstatus menunggu yang dapat disetujui.');
        }

        $book = $this->bookModel->find($loan['buku_id']);
        $user = $this->userModel->find($loan['pengguna_id']);
        if (!$book || !$user) {
            return redirect()->back()->with('error', 'Data buku atau anggota tidak ditemukan.');
        }
        if ((int) $book['stok'] < 1) {
            return redirect()->back()->with('error', 'Gagal menyetujui: stok buku sudah habis.');
        }

        $aturan     = $this->configPerpus->aturanKeanggotaan[$user['jenis_anggota']] ?? $this->configPerpus->aturanKeanggotaan['s1'];
        $tglPinjam  = date('Y-m-d');
        $jatuhTempo = date('Y-m-d', strtotime("+{$aturan['masa_pinjam_hari']} days"));

        $db->transBegin();
        $loanUpdate = [
            'tanggal_pinjam' => $tglPinjam,
            'jatuh_tempo'    => $jatuhTempo,
            'status'         => 'dipinjam',
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ];
        if ($hasNotificationFlag) {
            $loanUpdate['notifikasi_baru'] = 1;
        }

        $db->table('loans')
            ->where('id', $id)
            ->where('status', 'menunggu')
            ->update($loanUpdate);

        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            $latestLoan = $this->loanModel->find($id);
            if ($latestLoan && $latestLoan['status'] === 'dipinjam') {
                if ($hasNotificationFlag) {
                    $db->table('loans')->where('id', $id)->update(['notifikasi_baru' => 1]);
                } else {
                    $db->table('loans')->where('id', $id)->update(['diperbarui_pada' => date('Y-m-d H:i:s')]);
                }

                return redirect()->to('/admin/transactions')
                    ->with('success', 'Peminjaman sudah disetujui. Pemberitahuan tersedia di akun anggota.');
            }

            return redirect()->back()->with('error', 'Status pengajuan tidak berhasil diperbarui. Muat ulang daftar dan coba lagi.');
        }

        $db->table('books')
            ->set('stok', 'stok - 1', false)
            ->where('id', $book['id'])
            ->where('stok >', 0)
            ->update();

        if ($db->affectedRows() !== 1 || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan transaksi database.');
        }

        $db->transCommit();
        return redirect()->to('/admin/transactions')->with('success', 'Peminjaman disetujui dan stok buku otomatis berkurang.');
    }

    public function reject(int $id)
    {
        if (session()->get('peran') !== 'admin') {
            return redirect()->to('/login')->with('error', 'Aksi ini hanya dapat dilakukan oleh Admin.');
        }

        $db = \Config\Database::connect();
        $rejectUpdate = [
            'status' => 'ditolak',
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ];
        if ($db->fieldExists('notifikasi_baru', 'loans')) {
            $rejectUpdate['notifikasi_baru'] = 1;
        }

        $db->table('loans')
            ->where('id', $id)
            ->where('status', 'menunggu')
            ->update($rejectUpdate);

        if ($db->affectedRows() !== 1) {
            return redirect()->back()->with('error', 'Pengajuan tidak ditemukan atau sudah diproses.');
        }

        return redirect()->to('/admin/transactions')->with('success', 'Pengajuan peminjaman ditolak.');
    }

    // UC-03e: Perpanjang Pinjaman (Maksimal 1 kali, khusus S.1 & S.2 sesuai Tabel 1.2)
    public function extend(int $id)
    {
        $loan = $this->loanModel->find($id);
        if (!$loan || $loan['status'] !== 'dipinjam') {
            return redirect()->back()->with('error', 'Hanya buku yang sedang dipinjam yang dapat diperpanjang.');
        }
        if ((int) $loan['pengguna_id'] !== (int) session()->get('user_id')) {
            return redirect()->to('/loans')->with('error', 'Anda tidak dapat mengubah pinjaman anggota lain.');
        }

        $user   = $this->userModel->find($loan['pengguna_id']);
        if (!$user) {
            return redirect()->back()->with('error', 'Data anggota tidak ditemukan.');
        }
        $aturan = $this->configPerpus->aturanKeanggotaan[$user['jenis_anggota']] ?? $this->configPerpus->aturanKeanggotaan['s1'];

        if (!$aturan['bisa_perpanjang']) {
            return redirect()->back()->with('error', "Keanggotaan {$aturan['label']} tidak memiliki fasilitas perpanjangan.");
        }

        if ($loan['jumlah_perpanjangan'] >= 1) {
            return redirect()->back()->with('error', 'Perpanjangan hanya dapat dilakukan maksimal 1 kali.');
        }

        if (date('Y-m-d') > $loan['jatuh_tempo']) {
            return redirect()->back()->with('error', 'Buku yang sudah melewati jatuh tempo tidak dapat diperpanjang.');
        }

        $jatuhTempoBaru = date('Y-m-d', strtotime($loan['jatuh_tempo'] . " +{$aturan['hari_perpanjang']} days"));

        $this->loanModel->update($id, [
            'jatuh_tempo'         => $jatuhTempoBaru,
            'jumlah_perpanjangan' => $loan['jumlah_perpanjangan'] + 1,
        ]);

        // Dari one-page ("kembali=home") kembali ke beranda; selain itu tetap ke /loans
        $tujuan = $this->request->getPost('kembali') === 'home' ? '/' : '/loans';
        return redirect()->to($tujuan)->with('success', "Masa peminjaman berhasil diperpanjang {$aturan['hari_perpanjang']} hari hingga {$jatuhTempoBaru}.");
    }

    // UC-03c & UC-03d: Catat Pengembalian -> Stok Bertambah & Hitung Denda Otomatis
    public function returnBook(int $id)
    {
        if (session()->get('peran') !== 'admin') {
            return redirect()->to('/login')->with('error', 'Pengembalian buku hanya dapat dicatat oleh Admin.');
        }

        $db = \Config\Database::connect();
        $loan = $this->loanModel->find($id);
        if (!$loan || $loan['status'] !== 'dipinjam') {
            return redirect()->back()->with('error', 'Transaksi peminjaman tidak valid atau sudah dikembalikan.');
        }

        $book       = $this->bookModel->find($loan['buku_id']);
        if (!$book) {
            return redirect()->back()->with('error', 'Data buku tidak ditemukan.');
        }
        $tglKembali = date('Y-m-d');

        $db->transBegin();
        $db->table('loans')
            ->where('id', $id)
            ->where('status', 'dipinjam')
            ->where('tanggal_kembali IS NULL', null, false)
            ->update([
                'tanggal_kembali' => $tglKembali,
                'status'          => 'dikembalikan',
            ]);

        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Peminjaman sudah diproses atau tidak valid.');
        }

        $db->table('books')
            ->set('stok', 'stok + 1', false)
            ->where('id', $book['id'])
            ->update();

        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal memperbarui stok buku.');
        }

        $pesanDenda = '';
        if (strtotime($tglKembali) > strtotime($loan['jatuh_tempo'])) {
            $hariTerlambat = (int) floor((strtotime($tglKembali) - strtotime($loan['jatuh_tempo'])) / 86400);
            $jumlahDenda   = $hariTerlambat * $this->configPerpus->tarifDendaPerHari;

            if (!$this->fineModel->save([
                'peminjaman_id'  => $id,
                'hari_terlambat' => $hariTerlambat,
                'jumlah_denda'   => $jumlahDenda,
                'status_bayar'   => 'belum',
            ])) {
                $db->transRollback();
                log_message('error', 'Gagal menyimpan denda untuk pinjaman ' . $id . ': ' . json_encode($this->fineModel->errors()));
                return redirect()->back()->with('error', 'Gagal menyimpan denda; pengembalian belum dicatat.');
            }

            $pesanDenda = " Terlambat {$hariTerlambat} hari dengan denda Rp" . number_format($jumlahDenda, 0, ',', '.') . '.';
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal memproses pengembalian buku.');
        }

        $db->transCommit();
        return redirect()->to('/admin/transactions')->with('success', 'Pengembalian buku tercatat dan stok otomatis bertambah.' . $pesanDenda);
    }

    private function consumeNotifications(int $userId, array $loans): array
    {
        $db = \Config\Database::connect();
        $hasNotificationFlag = $db->fieldExists('notifikasi_baru', 'loans');
        $seen = session()->get('loan_notifications_seen') ?? [];
        $seenForUser = $seen[$userId] ?? [];
        $notifications = array_values(array_filter($loans, static function (array $loan) use ($hasNotificationFlag, $seenForUser): bool {
            if ($hasNotificationFlag) {
                return (int) ($loan['notifikasi_baru'] ?? 0) === 1;
            }

            return in_array($loan['status'], ['dipinjam', 'ditolak'], true)
                && !in_array((int) $loan['id'], $seenForUser, true);
        }));

        if ($notifications !== [] && $hasNotificationFlag) {
            $db->table('loans')
                ->where('pengguna_id', $userId)
                ->whereIn('id', array_column($notifications, 'id'))
                ->update(['notifikasi_baru' => 0]);
        } elseif ($notifications !== []) {
            $seen[$userId] = array_values(array_unique(array_merge(
                $seenForUser,
                array_map('intval', array_column($notifications, 'id'))
            )));
            session()->set('loan_notifications_seen', $seen);
        }

        return $notifications;
    }
}