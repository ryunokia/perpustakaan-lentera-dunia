<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLoanStatusNotifications extends Migration
{
    public function up()
    {
        $this->forge->addColumn('loans', [
            'notifikasi_baru' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('loans', 'notifikasi_baru');
    }
}
