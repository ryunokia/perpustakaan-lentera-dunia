<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDanaQrPaymentFieldsToFines extends Migration
{
    public function up()
    {
        $fields = [
            'bukti_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'nama_pengirim' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'catatan_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'dibayar_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'catatan_admin' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'diverifikasi_oleh' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'diverifikasi_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ];

        $toAdd = [];
        foreach ($fields as $name => $spec) {
            if (!$this->db->fieldExists($name, 'fines')) {
                $toAdd[$name] = $spec;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('fines', $toAdd);
        }
    }

    public function down()
    {
        $columns = [
            'bukti_pembayaran',
            'nama_pengirim',
            'catatan_pembayaran',
            'dibayar_pada',
            'catatan_admin',
            'diverifikasi_oleh',
            'diverifikasi_pada',
        ];

        $toDrop = [];
        foreach ($columns as $name) {
            if ($this->db->fieldExists($name, 'fines')) {
                $toDrop[] = $name;
            }
        }

        if ($toDrop !== []) {
            $this->forge->dropColumn('fines', $toDrop);
        }
    }
}
