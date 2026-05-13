<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStorefrontColumnsToProducts extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('products')) {
            return;
        }

        if (! $this->db->fieldExists('show_on_storefront', 'products')) {
            $this->forge->addColumn('products', [
                'show_on_storefront' => [
                    'type'    => 'TINYINT',
                    'constraint' => 1,
                    'default' => 0,
                    'null'    => false,
                    'after'   => 'sale_rate',
                ],
            ]);
        }

        if (! $this->db->fieldExists('view_count', 'products')) {
            $this->forge->addColumn('products', [
                'view_count' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                    'null'     => false,
                    'after'    => 'show_on_storefront',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('products')) {
            if ($this->db->fieldExists('view_count', 'products')) {
                $this->forge->dropColumn('products', 'view_count');
            }
            if ($this->db->fieldExists('show_on_storefront', 'products')) {
                $this->forge->dropColumn('products', 'show_on_storefront');
            }
        }
    }
}
