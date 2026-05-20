<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MakeCustomerMobileNullable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('customers') || ! $this->db->fieldExists('mobile', 'customers')) {
            return;
        }

        $this->forge->modifyColumn('customers', [
            'mobile' => [
                'name'       => 'mobile',
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        if (! $this->db->tableExists('customers') || ! $this->db->fieldExists('mobile', 'customers')) {
            return;
        }

        $this->forge->modifyColumn('customers', [
            'mobile' => [
                'name'       => 'mobile',
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
                'default'    => '',
            ],
        ]);
    }
}
