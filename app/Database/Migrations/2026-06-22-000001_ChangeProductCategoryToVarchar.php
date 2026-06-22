<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ChangeProductCategoryToVarchar extends Migration
{
    public function up()
    {
        // Change category from ENUM('steel','cement','other') to VARCHAR so
        // any free-text category value can be stored.
        $this->forge->modifyColumn('products', [
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'other',
                'null'       => false,
            ],
        ]);
    }

    public function down()
    {
        // Revert to ENUM – rows with values outside the enum will become ''
        $this->forge->modifyColumn('products', [
            'category' => [
                'type'       => 'ENUM',
                'constraint' => ['steel', 'cement', 'other'],
                'default'    => 'other',
                'null'       => false,
            ],
        ]);
    }
}
