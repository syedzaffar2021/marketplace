<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStorefrontOrderFlagToPosTransactions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pos_transactions', [
            'storefront_order' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'after' => 'delivery_status',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pos_transactions', 'storefront_order');
    }
}
