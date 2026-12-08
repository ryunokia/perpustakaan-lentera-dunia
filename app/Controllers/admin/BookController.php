<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\LoanModel;

class BookController extends BaseController
{
    protected BookModel $bookModel;
    protected CategoryModel $categoryModel;

    public function __construct()
    {
        $this->bookModel = new BookModel();
        $this->categoryModel = new CategoryModel();
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $kategoriId = $this->request->getGet('kategori_id');

        return view('admin/books', [
            'title' => 'Kelola Data Buku',
            'books' => $this->bookModel->searchCatalog(
                $keyword ?: null,
                $kategoriId !== null && $kategoriId !== '' ? (int) $kategoriId : null
            ),
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
            'keyword' => $keyword,
            'kategoriId' => $kategoriId,
        ]);
    }

    public function create()
    {
        return view('admin/book_form', [
            'title' => 'Tambah Buku',
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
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

        if (!$this->bookModel->save($this->bookData())) {
            log_message('error', 'Gagal menambahkan buku: ' . json_encode($this->bookModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Data buku gagal disimpan.');
        }

        return redirect()->to('/admin/books')->with('success', 'Buku berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $book = $this->bookModel->find($id);
        if (!$book) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Buku tidak ditemukan.');
        }

        return view('admin/book_form', [
            'title' => 'Edit Buku',
            'book' => $book,
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
        ]);
    }

    public function update(int $id)
    {
        if (!$this->bookModel->find($id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Buku tidak ditemukan.');
        }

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

        if (!$this->bookModel->update($id, $this->bookData())) {
            log_message('error', 'Gagal memperbarui buku ' . $id . ': ' . json_encode($this->bookModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Perubahan buku gagal disimpan.');
        }

        return redirect()->to('/admin/books')->with('success', 'Buku berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (!$this->bookModel->find($id)) {
            return redirect()->to('/admin/books')->with('error', 'Buku tidak ditemukan.');
        }

        if ((new LoanModel())->where('buku_id', $id)->countAllResults() > 0) {
            return redirect()->to('/admin/books')->with('error', 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman.');
        }

        if (!$this->bookModel->delete($id)) {
            log_message('error', 'Gagal menghapus buku ' . $id . ': ' . json_encode($this->bookModel->errors()));
            return redirect()->to('/admin/books')->with('error', 'Buku gagal dihapus.');
        }

        return redirect()->to('/admin/books')->with('success', 'Buku berhasil dihapus.');
    }

    private function bookData(): array
    {
        return [
            'kategori_id' => (int) $this->request->getPost('kategori_id'),
            'kode'        => trim((string) $this->request->getPost('kode')),
            'judul'       => trim((string) $this->request->getPost('judul')),
            'pengarang'   => trim((string) $this->request->getPost('pengarang')),
            'penerbit'    => trim((string) $this->request->getPost('penerbit')) ?: null,
            'tahun'       => trim((string) $this->request->getPost('tahun')) ?: null,
            'stok'        => (int) $this->request->getPost('stok'),
        ];
    }
}
