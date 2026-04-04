<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPositionToMenuCategories extends Migration
{
    public function up()
    {
        $this->forge->addColumn('menu_categories', [
            'position' => [
                'type'       => 'INT',
                'null'       => true,
                'after'      => 'permission_name', // Add after permission_name
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('menu_categories', 'position');
    }
}
