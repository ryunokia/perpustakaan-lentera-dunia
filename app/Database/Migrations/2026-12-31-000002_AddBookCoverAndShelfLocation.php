<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBookCoverAndShelfLocation extends Migration
{
    public function up()
    {
        $fields = [];

        if (!$this->db->fieldExists('sampul', 'books')) {
            $fields['sampul'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if (!$this->db->fieldExists('lokasi_rak', 'books')) {
            $fields['lokasi_rak'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('books', $fields);
        }
    }

    public function down()
    {
        foreach (['lokasi_rak', 'sampul'] as $name) {
            if ($this->db->fieldExists($name, 'books')) {
                $this->forge->dropColumn('books', $name);
            }
        }
    }
}
