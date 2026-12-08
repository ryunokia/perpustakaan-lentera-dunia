<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePerpustakaanTables extends Migration
{
    public function up()
    {
        // 1. Users
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'nama'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'           => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'kata_sandi'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'nim'             => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'jenis_anggota'   => ['type' => 'ENUM', 'constraint' => ['s1', 's1_skripsi', 's2', 's2_tesis'], 'default' => 's1'],
            'peran'           => ['type' => 'ENUM', 'constraint' => ['admin', 'anggota'], 'default' => 'anggota'],
            'dibuat_pada'     => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('users');

        // 2. Categories
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'nama'            => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'deskripsi'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibuat_pada'     => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('categories');

        // 3. Books
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'kategori_id'     => ['type' => 'INT', 'constraint' => 11],
            'kode'            => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'judul'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'pengarang'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'penerbit'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tahun'           => ['type' => 'CHAR', 'constraint' => 4, 'null' => true],
            'stok'            => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'dibuat_pada'     => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('kategori_id', 'categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('books');

        // 4. Loans
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'pengguna_id'         => ['type' => 'INT', 'constraint' => 11],
            'buku_id'             => ['type' => 'INT', 'constraint' => 11],
            'tanggal_pinjam'      => ['type' => 'DATE'],
            'jatuh_tempo'         => ['type' => 'DATE'],
            'tanggal_kembali'     => ['type' => 'DATE', 'null' => true],
            'jumlah_perpanjangan' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'status'              => ['type' => 'ENUM', 'constraint' => ['menunggu', 'dipinjam', 'dikembalikan', 'ditolak'], 'default' => 'menunggu'],
            'dibuat_pada'         => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('pengguna_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('buku_id', 'books', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('loans');

        // 5. Fines
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'peminjaman_id'  => ['type' => 'INT', 'constraint' => 11, 'unique' => true],
            'hari_terlambat' => ['type' => 'INT', 'constraint' => 11],
            'jumlah_denda'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'status_bayar'   => ['type' => 'ENUM', 'constraint' => ['belum', 'lunas'], 'default' => 'belum'],
            'dibuat_pada'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('peminjaman_id', 'loans', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('fines');
    }

    public function down()
    {
        $this->forge->dropTable('fines', true);
        $this->forge->dropTable('loans', true);
        $this->forge->dropTable('books', true);
        $this->forge->dropTable('categories', true);
        $this->forge->dropTable('users', true);
    }
}