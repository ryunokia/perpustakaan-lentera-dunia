<?php

namespace App\Controllers;

use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\UserModel;

class HomeController extends BaseController
{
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
}