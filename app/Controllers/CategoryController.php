<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\BookModel;

class CategoryController extends BaseController
{
    protected CategoryModel $categoryModel;
    protected BookModel $bookModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
        $this->bookModel     = new BookModel();
    }

    public function index()
    {
        return view('categories/index', [
            'title'      => 'Kelola Kategori Buku',
            'categories' => $this->categoryModel->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function create()
    {
        return view('categories/create', ['title' => 'Tambah Kategori']);
    }

    public function store()
    {
        $rules = [
            'nama'      => 'required|max_length[100]|is_unique[categories.nama]',
            'deskripsi' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->categoryModel->save([
            'nama'      => $this->request->getPost('nama'),
            'deskripsi' => $this->request->getPost('deskripsi'),
        ]);

        return redirect()->to('/categories')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $category = $this->categoryModel->find($id);
        if (!$category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        return view('categories/edit', [
            'title'    => 'Edit Kategori',
            'category' => $category,
        ]);
    }

    public function update(int $id)
    {
        $rules = [
            'nama'      => "required|max_length[100]|is_unique[categories.nama,id,{$id}]",
            'deskripsi' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->categoryModel->update($id, [
            'nama'      => $this->request->getPost('nama'),
            'deskripsi' => $this->request->getPost('deskripsi'),
        ]);

        return redirect()->to('/categories')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        // UC-02: Mencegah penghapusan kategori yang masih dipakai di tabel books
        $dipakaiBuku = $this->bookModel->where('kategori_id', $id)->countAllResults();
        if ($dipakaiBuku > 0) {
            return redirect()->to('/categories')->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh koleksi buku.');
        }

        $this->categoryModel->delete($id);
        return redirect()->to('/categories')->with('success', 'Kategori berhasil dihapus.');
    }
}