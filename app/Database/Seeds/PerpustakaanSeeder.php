<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PerpustakaanSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Akun Admin & Anggota Contoh
        $this->db->table('users')->insertBatch([
            [
                'nama'          => 'Admin Pustakawan',
                'email'         => 'admin@perpustakaan.ac.id',
                'kata_sandi'    => password_hash('admin123', PASSWORD_DEFAULT),
                'nim'           => 'ADMIN001',
                'jenis_anggota' => 's1',
                'peran'         => 'admin',
                'dibuat_pada'   => $now,
            ],
            [
                'nama'          => 'Fina Rizqiana Qonita',
                'email'         => 'fina@iwima.ac.id',
                'kata_sandi'    => password_hash('anggota123', PASSWORD_DEFAULT),
                'nim'           => '25.240.0010',
                'jenis_anggota' => 's1',
                'peran'         => 'anggota',
                'dibuat_pada'   => $now,
            ],
        ]);

        // Kategori Awal (Sesuai Subbab 1.4)
        $this->db->table('categories')->insertBatch([
            ['nama' => 'Buku Umum', 'deskripsi' => 'Koleksi buku teks perkuliahan umum', 'dibuat_pada' => $now],
            ['nama' => 'Referensi', 'deskripsi' => 'Kamus, ensiklopedia, dan buku panduan teknis', 'dibuat_pada' => $now],
            ['nama' => 'Tugas Akhir', 'deskripsi' => 'Skripsi dan tesis mahasiswa', 'dibuat_pada' => $now],
        ]);

        // Buku Awal
        $this->db->table('books')->insertBatch([
            [
                'kategori_id' => 1,
                'kode'        => 'BK-001',
                'judul'       => 'Pemrograman Web Modern dengan CodeIgniter 4',
                'pengarang'   => 'Budi Raharjo',
                'penerbit'    => 'Informatika',
                'tahun'       => '2025',
                'stok'        => 5,
                'dibuat_pada' => $now,
            ],
            [
                'kategori_id' => 2,
                'kode'        => 'BK-002',
                'judul'       => 'Basis Data Relasional & SQL Terapan',
                'pengarang'   => 'Abdul Kadir',
                'penerbit'    => 'Andi Offset',
                'tahun'       => '2024',
                'stok'        => 3,
                'dibuat_pada' => $now,
            ],
        ]);
    }
}