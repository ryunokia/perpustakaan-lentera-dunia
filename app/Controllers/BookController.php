<?php

namespace App\Controllers;

use App\Models\BookModel;
use App\Models\CategoryModel;

class BookController extends BaseController
{
    protected BookModel $bookModel;
    protected CategoryModel $categoryModel;

    public function __construct()
    {
        $this->bookModel     = new BookModel();$this->categoryModel = new CategoryModel();
    }

    // Katalog OPAC (Anggota & Publik)
    public function index()
    {
        $keyword          = trim((string)$this->request->getGet('q'));
        $kategoriRaw      =$this->request->getGet('kategori_id');
        $kategoriId       = ($kategoriRaw !== null && $kategoriRaw !== '') ? (int)$kategoriRaw : null;
        $status           = (string)$this->request->getGet('status');
        $hasDatabaseBooks =$this->bookModel->countAll() > 0;

        $books = $this->bookModel->searchCatalog($keyword !== '' ? $keyword : null,$kategoriId,
            10
        );

        if (in_array($status, ['tersedia', 'dipinjam'], true)) {
            $books = array_values(array_filter($books, static function (array $book) use ($status): bool {
                return ($status === 'tersedia') === ((int) ($book['stok'] ?? 0) > 0);
            }));
        }

        return view('books/index', [
            'title'           => 'e-Resources: OPAC',
            'books'           => $books,
            'pager'           => $this->bookModel->pager,
            'categories'      => $this->categoryModel->orderBy('nama')->findAll(),
            'keyword'         => $keyword,
            'kategoriId'      => $kategoriId,
            'selectedStat'    => $status,
            'isSampleCatalog' => !$hasDatabaseBooks,
        ]);
    }
}