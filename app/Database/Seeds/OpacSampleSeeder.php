<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class OpacSampleSeeder extends Seeder
{
    public function run()
    {
        $samples = [
            [
                'kode' => 'MAT-001',
                'judul' => 'Struktur Data & Algoritma',
                'pengarang' => 'Rinaldi Munir',
                'kategori' => 'Algoritma & Struktur Data',
                'tahun' => '2023',
            ],
            [
                'kode' => 'MAT-002',
                'judul' => 'Basis Data Lanjut & Optimasi Query',
                'pengarang' => 'Budi Raharjo',
                'kategori' => 'Basis Data',
                'tahun' => '2024',
            ],
            [
                'kode' => 'MAT-003',
                'judul' => 'Rekayasa Perangkat Lunak Terstruktur',
                'pengarang' => 'Rosa A. S.',
                'kategori' => 'Rekayasa Perangkat Lunak',
                'tahun' => '2022',
            ],
            [
                'kode' => 'MAT-004',
                'judul' => 'Jaringan Komputer & Keamanan Siber',
                'pengarang' => 'Onno W. Purbo',
                'kategori' => 'Jaringan Komputer',
                'tahun' => '2023',
            ],
            [
                'kode' => 'MAT-005',
                'judul' => 'Kecerdasan Buatan & Pembelajaran Mesin',
                'pengarang' => 'Kusrini',
                'kategori' => 'Kecerdasan Buatan',
                'tahun' => '2024',
            ],
        ];

        foreach ($samples as $sample) {
            $category = $this->db->table('categories')
                ->where('nama', $sample['kategori'])
                ->get()
                ->getRowArray();

            if (!$category) {
                $this->db->table('categories')->insert([
                    'nama' => $sample['kategori'],
                    'deskripsi' => 'Koleksi mata kuliah ' . $sample['kategori'],
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                    'diperbarui_pada' => date('Y-m-d H:i:s'),
                ]);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }

            $bookExists = $this->db->table('books')
                ->where('kode', $sample['kode'])
                ->countAllResults() > 0;

            if (!$bookExists) {
                $this->db->table('books')->insert([
                    'kategori_id' => $categoryId,
                    'kode' => $sample['kode'],
                    'judul' => $sample['judul'],
                    'pengarang' => $sample['pengarang'],
                    'penerbit' => null,
                    'tahun' => $sample['tahun'],
                    'stok' => 3,
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                    'diperbarui_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
