<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBarcodeAndImageToProducts extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'barcode' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'id',
            ],
            'image' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'sale_rate',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'barcode');
        $this->forge->dropColumn('products', 'image');
    }
}
