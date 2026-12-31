<?php

namespace App\Controllers;

use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\FineModel;
use App\Models\LoanModel;
use App\Models\UserModel;

class HomeController extends BaseController
{
    public function bookDetail(int $id)
    {
        $book = (new BookModel())
            ->select('books.*, categories.nama AS nama_kategori')
            ->join('categories', 'categories.id = books.kategori_id', 'left')
            ->find($id);

        if (!$book) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Buku tidak ditemukan.');
        }

        return view('book_detail', [
            'title' => $book['judul'],
            'book'  => $book,
        ]);
    }
    // Halaman utama one-page (route "/"): termasuk OPAC lengkap di #koleksi
    public function landing()
    {
        $keyword     = trim((string) $this->request->getGet('q'));
        $kategoriRaw = $this->request->getGet('kategori_id');
        $kategoriId  = ($kategoriRaw !== null && $kategoriRaw !== '') ? (int) $kategoriRaw : null;
        $status      = (string) $this->request->getGet('status');
        $statusFilter = in_array($status, ['tersedia', 'dipinjam'], true) ? $status : null;

        // OPAC: pencarian + filter + pagination (8 buku per halaman)
        $bookModel = new BookModel();
        $books = $bookModel->searchCatalog(
            $keyword !== '' ? $keyword : null,
            $kategoriId,
            8,
            $statusFilter
        );
        $pager = $bookModel->pager;

        $configPerpus = config('Perpustakaan');
        $isLoggedIn   = (bool) session()->get('logged_in');
        $isAdmin      = session()->get('peran') === 'admin';

        // Ringkasan Area Anggota (hanya untuk anggota yang sedang login)
        $member = ($isLoggedIn && !$isAdmin)
            ? $this->memberSummary((int) session()->get('user_id'))
            : null;

        return view('landing', [
            'title'        => 'Beranda',
            'stats'        => $this->collectionStats(),
            'categories'   => (new CategoryModel())
                ->select('categories.id, categories.nama, COUNT(books.id) AS jumlah')
                ->join('books', 'books.kategori_id = categories.id', 'left')
                ->groupBy('categories.id, categories.nama')
                ->orderBy('categories.nama')
                ->findAll(),
            'books'        => $books,
            'totalHasil'   => $pager->getTotal(),
            'curPage'      => $pager->getCurrentPage(),
            'pageCount'    => $pager->getPageCount(),
            'keyword'      => $keyword,
            'kategoriId'   => $kategoriId,
            'statusFilter' => $statusFilter ?? '',
            'aturan'       => $configPerpus->aturanKeanggotaan,
            'tarifDenda'   => $configPerpus->tarifDendaPerHari,
            'isLoggedIn'   => $isLoggedIn,
            'isAdmin'      => $isAdmin,
            'namaUser'     => (string) session()->get('nama'),
            'member'       => $member,
        ]);
    }

    public function index()
    {
        $bookModel = new BookModel();

        $countByCategory = static function (string $nama): int {
            return (new BookModel())
                ->join('categories', 'categories.id = books.kategori_id')
                ->where('categories.nama', $nama)
                ->countAllResults();
        };

        return view('beranda', [
            'title'      => 'Beranda',
            'stats'      => [
                'buku'        => $bookModel->countAll(),
                'referensi'   => $countByCategory('Referensi'),
                'tugas_akhir' => $countByCategory('Tugas Akhir'),
                'anggota'     => (new UserModel())->where('peran', 'anggota')->countAllResults(),
            ],
            'categories' => (new CategoryModel())->orderBy('nama')->findAll(),
            'latest'     => (new BookModel())
                ->select('books.*, categories.nama AS nama_kategori')
                ->join('categories', 'categories.id = books.kategori_id', 'left')
                ->orderBy('books.id', 'DESC')
                ->findAll(3),
        ]);
    }

    private function collectionStats(): array
    {
        $countByCategory = static function (string $nama): int {
            return (new BookModel())
                ->join('categories', 'categories.id = books.kategori_id')
                ->where('categories.nama', $nama)
                ->countAllResults();
        };

        return [
            'buku'        => (new BookModel())->countAll(),
            'referensi'   => $countByCategory('Referensi'),
            'tugas_akhir' => $countByCategory('Tugas Akhir'),
            'anggota'     => (new UserModel())->where('peran', 'anggota')->countAllResults(),
        ];
    }

    /**
     * Ringkasan untuk section #anggota: pinjaman, estimasi denda berjalan,
     * dan denda tercatat beserta status pembayaran Midtrans.
     * Hanya membaca data: notifikasi baru TIDAK ditandai terbaca di sini,
     * data ini ditampilkan pada dashboard baru di section #anggota.
     */
    private function memberSummary(int $userId): ?array
    {
        $user = (new UserModel())->find($userId);
        if (!$user) {
            return null;
        }

        $config = config('Perpustakaan');
        $aturan = $config->aturanKeanggotaan[$user['jenis_anggota']] ?? $config->aturanKeanggotaan['s1'];
        $tarif  = (int) $config->tarifDendaPerHari;
        $today  = date('Y-m-d');

        $active    = [];
        $waiting   = [];
        $history   = [];
        $terlambat = 0;
        $estimasi  = 0;
        $unread    = 0;
        $nearest   = null;

        foreach ((new LoanModel())->getLoansWithRelations($userId) as $loan) {
            if ((int) ($loan['notifikasi_baru'] ?? 0) === 1) {
                $unread++;
            }

            if ($loan['status'] === 'dipinjam') {
                $loan['terlambat']      = $loan['jatuh_tempo'] < $today;
                $loan['hari_terlambat'] = 0;
                $loan['estimasi_denda'] = 0;

                if ($loan['terlambat']) {
                    $terlambat++;
                    $loan['hari_terlambat'] = (int) floor((strtotime($today) - strtotime($loan['jatuh_tempo'])) / 86400);
                    $loan['estimasi_denda'] = $loan['hari_terlambat'] * $tarif;
                    $estimasi += $loan['estimasi_denda'];
                }

                // Aksi perpanjang: aturan sama dengan LoanController::extend()
                $loan['bisa_perpanjang'] = false;
                $loan['catatan']         = '-';
                if (empty($aturan['bisa_perpanjang'])) {
                    $loan['catatan'] = 'Tidak dapat diperpanjang';
                } elseif ((int) $loan['jumlah_perpanjangan'] >= 1) {
                    $loan['catatan'] = 'Sudah diperpanjang';
                } elseif (!$loan['terlambat']) {
                    $loan['bisa_perpanjang'] = true;
                }

                $active[] = $loan;
                if ($nearest === null || $loan['jatuh_tempo'] < $nearest) {
                    $nearest = $loan['jatuh_tempo'];
                }
            } elseif ($loan['status'] === 'menunggu') {
                $waiting[] = $loan;
            } elseif (in_array($loan['status'], ['dikembalikan', 'ditolak', 'dibatalkan'], true)) {
                $history[] = $loan;
            }
        }

        // Denda tercatat + status pembayaran
        $unpaid     = [];
        $paid       = [];
        $totalBelum = 0;

        foreach ((new FineModel())->getFinesDetail($userId) as $f) {
            $state = FineModel::paymentState($f);

            $item = [
                'id'      => (int) $f['id'],
                'judul'   => $f['judul_buku'],
                'tenggat' => $f['tenggat'],
                'hari'    => (int) $f['hari_terlambat'],
                'jumlah'  => (int) $f['jumlah_denda'],
                'state'   => $state,
                'metode'  => FineModel::paymentMethodLabel((string) ($f['midtrans_payment_type'] ?? '')),
                'dibayar' => $f['midtrans_paid_at'] ?? null,
                'order'   => (string) ($f['midtrans_order_id'] ?? ''),
                'catatan' => (string) ($f['catatan_admin'] ?? ''),
                'bukti'   => !empty($f['bukti_pembayaran']),
            ];

            if ($state === 'lunas') {
                $paid[] = $item;
            } else {
                $unpaid[]    = $item;
                $totalBelum += $item['jumlah'];
            }
        }

        $nama = (string) $user['nama'];

        return [
            'nama'           => $nama,
            'nim'            => $user['nim'],
            'inisial'        => mb_strtoupper(mb_substr(trim($nama), 0, 1)) ?: 'A',
            'aturan'         => $aturan,
            'aktif'          => $active,
            'menunggu_list'  => $waiting,
            'riwayat'        => array_slice($history, 0, 8),
            'kuota'          => (int) $aturan['max_buku'],
            'terpakai'       => count($active) + count($waiting),
            'terlambat'      => $terlambat,
            'terdekat'       => $nearest,
            'estimasi_denda' => $estimasi,
            'total_denda'    => $totalBelum,
            'jumlah_belum'   => count($unpaid),
            'denda'          => array_merge($unpaid, array_slice($paid, 0, 5)),
            'notifikasi'     => $unread,
        ];
    }
}