<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOpeningBalancesToCustomers extends Migration
{
    public function up()
    {
        $fields = [
            'opening_total' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'after' => 'mobile'
            ],
            'opening_paid' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'after' => 'opening_total'
            ],
        ];
        $this->forge->addColumn('customers', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('customers', ['opening_total', 'opening_paid']);
    }
}
