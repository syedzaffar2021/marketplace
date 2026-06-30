<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds a `description` TEXT column to products so storefront can
 * display product details, specifications, and material info.
 */
class AddDescriptionToProducts extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('description', 'products')) {
            $this->forge->addColumn('products', [
                'description' => [
                    'type'    => 'TEXT',
                    'null'    => true,
                    'after'   => 'name',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('description', 'products')) {
            $this->forge->dropColumn('products', 'description');
        }
    }
}
