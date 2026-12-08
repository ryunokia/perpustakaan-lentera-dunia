<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMidtransPaymentFieldsToFines extends Migration
{
    public function up()
    {
        $this->forge->addColumn('fines', [
            'midtrans_order_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'unique'     => true,
            ],
            'midtrans_snap_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'midtrans_redirect_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'midtrans_transaction_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'midtrans_payment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'midtrans_paid_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('fines', [
            'midtrans_order_id',
            'midtrans_snap_token',
            'midtrans_redirect_url',
            'midtrans_transaction_status',
            'midtrans_payment_type',
            'midtrans_paid_at',
        ]);
    }
}
