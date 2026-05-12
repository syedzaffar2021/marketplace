<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentFieldsToPosTransactions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pos_transactions', [
            'payment_method' => [
                'type' => 'ENUM',
                'constraint' => ['cash', 'bank', 'easypaisa', 'jazzcash'],
                'default' => 'cash',
                'after' => 'paid',
            ],
            'bank_account_id' => [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true,
                'after' => 'payment_method',
            ],
            'delivery_status' => [
                'type' => 'ENUM',
                'constraint' => ['pending', 'completed'],
                'default' => 'completed',
                'after' => 'pre_booking',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pos_transactions', 'payment_method');
        $this->forge->dropColumn('pos_transactions', 'bank_account_id');
        $this->forge->dropColumn('pos_transactions', 'delivery_status');
    }
}
