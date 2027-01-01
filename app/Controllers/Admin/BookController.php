<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookModel;
use App\Models\CategoryModel;

class BookController extends BaseController
{
    protected BookModel $bookModel;
    protected CategoryModel $categoryModel;

    public function __construct()
    {
        $this->bookModel     = new BookModel();
        $this->categoryModel = new CategoryModel();
    }

    // Daftar & Pencarian Buku (Panel Admin)
    public function index()
    {
        $keyword     = trim((string) $this->request->getGet('q'));
        $kategoriRaw = $this->request->getGet('kategori_id');
        $kategoriId  = ($kategoriRaw !== null && $kategoriRaw !== '') ? (int) $kategoriRaw : null;

        return view('admin/books', [
            'title'      => 'Kelola Data Buku',
            'books'      => $this->bookModel->searchCatalog(
                $keyword !== '' ? $keyword : null,
                $kategoriId,
                10
            ),
            'pager'      => $this->bookModel->pager,
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
            'keyword'    => $keyword,
            'kategoriId' => $kategoriId,
        ]);
    }

    // Form Tambah Buku
    public function create()
    {
        return view('admin/book_form', [
            'title'      => 'Tambah Buku',
            'book'       => null,
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
        ]);
    }

    // Simpan Buku Baru
    public function store()
    {
        $rules = [
            'kode'        => 'required|max_length[30]|is_unique[books.kode]',
            'judul'       => 'required|max_length[200]',
            'pengarang'   => 'required|max_length[100]',
            'penerbit'    => 'permit_empty|max_length[100]',
            'lokasi_rak'  => 'permit_empty|max_length[100]',
            'kategori_id' => 'required|integer',
            'tahun'       => 'permit_empty|exact_length[4]|integer|greater_than_equal_to[1900]|less_than_equal_to[2100]',
            'stok'        => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->bookData();
        $this->bookModel->insert($data);

        return redirect()->to('/admin/books')->with('success', 'Data buku berhasil ditambahkan.');
    }

    // Form Edit Buku
    public function edit(int $id)
    {
        $book = $this->bookModel->find($id);

        if (!$book) {
            return redirect()->to('/admin/books')->with('error', 'Data buku tidak ditemukan.');
        }

        return view('admin/book_form', [
            'title'      => 'Edit Buku',
            'book'       => $book,
            'categories' => $this->categoryModel->orderBy('nama')->findAll(),
        ]);
    }

    // Simpan Perubahan Buku
    public function update(int $id)
    {
        $book = $this->bookModel->find($id);

        if (!$book) {
            return redirect()->to('/admin/books')->with('error', 'Data buku tidak ditemukan.');
        }

        $rules = [
            'kode'        => "required|max_length[30]|is_unique[books.kode,id,{$id}]",
            'judul'       => 'required|max_length[200]',
            'pengarang'   => 'required|max_length[100]',
            'penerbit'    => 'permit_empty|max_length[100]',
            'lokasi_rak'  => 'permit_empty|max_length[100]',
            'kategori_id' => 'required|integer',
            'tahun'       => 'permit_empty|exact_length[4]|integer|greater_than_equal_to[1900]|less_than_equal_to[2100]',
            'stok'        => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->bookData();
        if (!$this->bookModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('error', 'Data buku gagal diperbarui.');
        }

        return redirect()->to('/admin/books')->with('success', 'Data buku berhasil diperbarui.');
    }

    // Hapus Buku
    public function delete(int $id)
    {
        $book = $this->bookModel->find($id);

        if (!$book) {
            return redirect()->to('/admin/books')->with('error', 'Data buku tidak ditemukan.');
        }

        $this->bookModel->delete($id);

        return redirect()->to('/admin/books')->with('success', 'Data buku berhasil dihapus.');
    }

    // Data buku dari form (nama field sesuai kolom database)
    private function bookData(): array
    {
        $tahun    = trim((string) $this->request->getPost('tahun'));
        $penerbit = trim((string) $this->request->getPost('penerbit'));
        $lokasi   = trim((string) $this->request->getPost('lokasi_rak'));

        return [
            'kode'        => trim((string) $this->request->getPost('kode')),
            'judul'       => trim((string) $this->request->getPost('judul')),
            'pengarang'   => trim((string) $this->request->getPost('pengarang')),
            'penerbit'    => $penerbit !== '' ? $penerbit : null,
            'lokasi_rak'  => $lokasi !== '' ? $lokasi : null,
            'kategori_id' => (int) $this->request->getPost('kategori_id'),
            'tahun'       => $tahun !== '' ? $tahun : null,
            'stok'        => (int) $this->request->getPost('stok'),
        ];
    }

}