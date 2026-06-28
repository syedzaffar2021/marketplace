<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDiscountAndTaxToProducts extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('products')) {
            return;
        }

        if (! $this->db->fieldExists('discount', 'products')) {
            $this->forge->addColumn('products', [
                'discount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '14,2',
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'sale_rate',
                ],
            ]);
        }

        if (! $this->db->fieldExists('is_discount_visible', 'products')) {
            $this->forge->addColumn('products', [
                'is_discount_visible' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'discount',
                ],
            ]);
        }

        if (! $this->db->fieldExists('tax', 'products')) {
            $this->forge->addColumn('products', [
                'tax' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '14,2',
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'is_discount_visible',
                ],
            ]);
        }

        if (! $this->db->fieldExists('is_tax_visible', 'products')) {
            $this->forge->addColumn('products', [
                'is_tax_visible' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'tax',
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('products')) {
            return;
        }

        foreach (['is_tax_visible', 'tax', 'is_discount_visible', 'discount'] as $field) {
            if ($this->db->fieldExists($field, 'products')) {
                $this->forge->dropColumn('products', $field);
            }
        }
    }
}
