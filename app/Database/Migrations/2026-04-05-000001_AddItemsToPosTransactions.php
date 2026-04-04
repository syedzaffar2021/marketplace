<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemsToPosTransactions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pos_transactions', [
            'items' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'after' => 'rate',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pos_transactions', 'items');
    }
}
