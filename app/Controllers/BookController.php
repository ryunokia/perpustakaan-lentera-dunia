<?php

namespace App\Controllers;

use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\LoanModel;

class BookController extends BaseController
{
    protected BookModel $bookModel;
    protected CategoryModel $categoryModel;
    protected LoanModel $loanModel;

    public function __construct()
    {
        $this->bookModel     = new BookModel();
        $this->categoryModel = new CategoryModel();
        $this->loanModel     = new LoanModel();
    }

    // Katalog OPAC (Anggota & Publik) sekaligus Kelola Data Buku (Admin)
    public function index()
    {
        $keyword    = $this->request->getGet('q');
        $kategoriId = $this->request->getGet('kategori_id') ? (int) $this->request->getGet('kategori_id') : null;
        $status     = (string) $this->request->getGet('status');
        $hasDatabaseBooks = $this->bookModel->countAll() > 0;
        $books      = $this->bookModel->searchCatalog($keyword, $kategoriId);

        if (in_array($status, ['tersedia', 'dipinjam'], true)) {
            $books = array_values(array_filter($books, static function (array $book) use ($status): bool {
                return ($status === 'tersedia') === ((int) $book['stok'] > 0);
            }));
        }

        return view('books/index', [
            'title'      => 'Katalog & Data Koleksi Buku',
            'books'      => $books,
            'categories' => $this->categoryModel->findAll(),
            'keyword'    => $keyword,
            'kategoriId' => $kategoriId,
            'selectedStat' => $status,
            'isSampleCatalog' => !$hasDatabaseBooks,
        ]);
    }

    public function create()
    {
        return view('books/create', [
            'title'      => 'Tambah Buku Baru',
            'categories' => $this->categoryModel->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'kategori_id' => 'required|integer|is_not_unique[categories.id]',
            'kode'        => 'required|max_length[30]|is_unique[books.kode]',
            'judul'       => 'required|max_length[200]',
            'pengarang'   => 'required|max_length[100]',
            'penerbit'    => 'permit_empty|max_length[100]',
            'tahun'       => 'permit_empty|exact_length[4]|numeric',
            'stok'        => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->bookModel->save([
            'kategori_id' => $this->request->getPost('kategori_id'),
            'kode'        => $this->request->getPost('kode'),
            'judul'       => $this->request->getPost('judul'),
            'pengarang'   => $this->request->getPost('pengarang'),
            'penerbit'    => $this->request->getPost('penerbit'),
            'tahun'       => $this->request->getPost('tahun') ?: null,
            'stok'        => $this->request->getPost('stok'),
        ]);

        return redirect()->to('/books')->with('success', 'Data buku berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $book = $this->bookModel->find($id);
        if (!$book) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Buku tidak ditemukan.');
        }

        return view('books/edit', [
            'title'      => 'Edit Data Buku',
            'book'       => $book,
            'categories' => $this->categoryModel->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $rules = [
            'kategori_id' => 'required|integer|is_not_unique[categories.id]',
            'kode'        => "required|max_length[30]|is_unique[books.kode,id,{$id}]",
            'judul'       => 'required|max_length[200]',
            'pengarang'   => 'required|max_length[100]',
            'penerbit'    => 'permit_empty|max_length[100]',
            'tahun'       => 'permit_empty|exact_length[4]|numeric',
            'stok'        => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->bookModel->update($id, [
            'kategori_id' => $this->request->getPost('kategori_id'),
            'kode'        => $this->request->getPost('kode'),
            'judul'       => $this->request->getPost('judul'),
            'pengarang'   => $this->request->getPost('pengarang'),
            'penerbit'    => $this->request->getPost('penerbit'),
            'tahun'       => $this->request->getPost('tahun') ?: null,
            'stok'        => $this->request->getPost('stok'),
        ]);

        return redirect()->to('/books')->with('success', 'Data buku berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        // UC-02: Mencegah penghapusan buku yang masih memiliki riwayat transaksi di loans
        $dipakaiTransaksi = $this->loanModel->where('buku_id', $id)->countAllResults();
        if ($dipakaiTransaksi > 0) {
            return redirect()->to('/books')->with('error', 'Buku tidak dapat dihapus karena masih tercatat dalam riwayat peminjaman.');
        }

        $this->bookModel->delete($id);
        return redirect()->to('/books')->with('success', 'Data buku berhasil dihapus.');
    }
}