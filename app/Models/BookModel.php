<?php

namespace App\Models;

use CodeIgniter\Model;

class BookModel extends Model
{
    protected $table            = 'books';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = ['kategori_id', 'kode', 'judul', 'pengarang', 'penerbit', 'tahun', 'isbn', 'deskripsi', 'lokasi_rak', 'sampul', 'stok'];
    protected $useTimestamps    = true;
    protected $createdField     = 'dibuat_pada';
    protected $updatedField     = 'diperbarui_pada';

    // Pencarian Katalog OPAC berdasarkan judul, pengarang, kode, atau kategori (UC-02v)
   public function searchCatalog(?string $keyword = null, ?int $kategoriId = null, ?int $perPage = null, ?string $status = null): array
    {
        $builder = $this->select('books.*, categories.nama AS nama_kategori')
                        ->join('categories', 'categories.id = books.kategori_id', 'left');

        if (!empty($kategoriId)) {
            $builder->where('books.kategori_id', $kategoriId);
        }

        if (!empty($keyword)) {
            $builder->groupStart()
                    ->like('books.judul', $keyword)
                    ->orLike('books.pengarang', $keyword)
                    ->orLike('books.kode', $keyword)
                    ->groupEnd();
        }

        // Filter status berdasarkan stok
        if ($status === 'tersedia') {
            $builder->where('books.stok >', 0);
        } elseif ($status === 'dipinjam') {
            $builder->where('books.stok', 0);
        }

        $builder->orderBy('books.id', 'DESC');

        return $perPage ? $builder->paginate($perPage) : $builder->findAll();
    }
}