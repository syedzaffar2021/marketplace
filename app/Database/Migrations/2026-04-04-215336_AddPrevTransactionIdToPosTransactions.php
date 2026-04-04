<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPrevTransactionIdToPosTransactions extends Migration
{
    public function up()
    {
        $fields = [
            'prev_transaction_id' => [
                'type'       => 'BIGINT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id', // adjust if needed
            ],
        ];

        $this->forge->addColumn('pos_transactions', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('pos_transactions', 'prev_transaction_id');
    }
}
