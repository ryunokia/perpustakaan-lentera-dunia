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
            [
                'kode' => 'BK-001',
                'judul' => 'Pemrograman Web Modern dengan CodeIgniter 4',
                'pengarang' => 'Budi Raharjo',
                'kategori' => 'Rekayasa Perangkat Lunak',
                'tahun' => '2025',
            ],
            [
                'kode' => 'BK-002',
                'judul' => 'Basis Data Relasional & SQL Terapan',
                'pengarang' => 'Abdul Kadir',
                'kategori' => 'Basis Data',
                'tahun' => '2024',
            ],
        ];

        $lokasiRak = [
            'MAT-001' => 'Rak A1 - Lantai 1',
            'MAT-002' => 'Rak A2 - Lantai 1',
            'MAT-003' => 'Rak B1 - Lantai 1',
            'MAT-004' => 'Rak B2 - Lantai 1',
            'MAT-005' => 'Rak C1 - Lantai 2',
            'BK-001' => 'Rak C2 - Lantai 2',
            'BK-002' => 'Rak A2 - Lantai 1',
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
                    'lokasi_rak' => $lokasiRak[$sample['kode']] ?? null,
                    'sampul' => null,
                    'stok' => 3,
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                    'diperbarui_pada' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $book = $this->db->table('books')
                    ->select('id, sampul, lokasi_rak')
                    ->where('kode', $sample['kode'])
                    ->get()
                    ->getRowArray();

                if ($book) {
                    $update = [];
                    if (empty($book['lokasi_rak'])) {
                        $update['lokasi_rak'] = $lokasiRak[$sample['kode']] ?? null;
                    }
                    if ($update !== []) {
                        $update['diperbarui_pada'] = date('Y-m-d H:i:s');
                        $this->db->table('books')->where('id', (int) $book['id'])->update($update);
                    }
                }
            }
        }
    }
}
