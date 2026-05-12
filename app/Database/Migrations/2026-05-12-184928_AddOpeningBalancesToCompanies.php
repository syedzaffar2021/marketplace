<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOpeningBalancesToCompanies extends Migration
{
    public function up()
    {
        $fields = [
            'opening_total' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'after' => 'address'
            ],
            'opening_paid' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'after' => 'opening_total'
            ],
        ];
        $this->forge->addColumn('companies', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', ['opening_total', 'opening_paid']);
    }
}
