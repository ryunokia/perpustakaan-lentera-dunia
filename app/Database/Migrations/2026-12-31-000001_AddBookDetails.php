<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBookDetails extends Migration
{
    public function up()
    {
        $fields = [
            'isbn' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'deskripsi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'lokasi_rak' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'sampul' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ];

        $toAdd = [];
        foreach ($fields as $name => $spec) {
            if (!$this->db->fieldExists($name, 'books')) {
                $toAdd[$name] = $spec;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('books', $toAdd);
        }
    }

    public function down()
    {
        foreach (['isbn', 'deskripsi', 'lokasi_rak', 'sampul'] as $name) {
            if ($this->db->fieldExists($name, 'books')) {
                $this->forge->dropColumn('books', $name);
            }
        }
    }
}
