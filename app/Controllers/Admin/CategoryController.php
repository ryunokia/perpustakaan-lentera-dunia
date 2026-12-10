<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookModel;
use App\Models\CategoryModel;

class CategoryController extends BaseController
{
    protected CategoryModel $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
    }

    public function index()
    {
        return view('admin/categories', [
            'title' => 'Kelola Kategori Buku',
            'categories' => $this->categoryModel->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function create()
    {
        return view('admin/category_form', ['title' => 'Tambah Kategori']);
    }

    public function store()
    {
        if (!$this->validate([
            'nama' => 'required|max_length[100]|is_unique[categories.nama]',
            'deskripsi' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (!$this->categoryModel->save($this->categoryData())) {
            log_message('error', 'Gagal menambahkan kategori: ' . json_encode($this->categoryModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Kategori gagal disimpan.');
        }

        return redirect()->to('/admin/categories')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $category = $this->categoryModel->find($id);
        if (!$category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        return view('admin/category_form', [
            'title' => 'Edit Kategori',
            'category' => $category,
        ]);
    }

    public function update(int $id)
    {
        if (!$this->categoryModel->find($id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        if (!$this->validate([
            'nama' => "required|max_length[100]|is_unique[categories.nama,id,{$id}]",
            'deskripsi' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (!$this->categoryModel->update($id, $this->categoryData())) {
            log_message('error', 'Gagal memperbarui kategori ' . $id . ': ' . json_encode($this->categoryModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Perubahan kategori gagal disimpan.');
        }

        return redirect()->to('/admin/categories')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (!$this->categoryModel->find($id)) {
            return redirect()->to('/admin/categories')->with('error', 'Kategori tidak ditemukan.');
        }

        if ((new BookModel())->where('kategori_id', $id)->countAllResults() > 0) {
            return redirect()->to('/admin/categories')->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh buku.');
        }

        if (!$this->categoryModel->delete($id)) {
            log_message('error', 'Gagal menghapus kategori ' . $id . ': ' . json_encode($this->categoryModel->errors()));
            return redirect()->to('/admin/categories')->with('error', 'Kategori gagal dihapus.');
        }

        return redirect()->to('/admin/categories')->with('success', 'Kategori berhasil dihapus.');
    }

    private function categoryData(): array
    {
        return [
            'nama' => trim((string) $this->request->getPost('nama')),
            'deskripsi' => trim((string) $this->request->getPost('deskripsi')) ?: null,
        ];
    }
}
