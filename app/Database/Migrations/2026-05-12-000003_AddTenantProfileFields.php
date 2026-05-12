<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTenantProfileFields extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('tenants')) {
            return;
        }

        $fields = [
            'description' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'slug',
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'description',
            ],
            'contact' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'email',
            ],
        ];

        foreach ($fields as $field => $definition) {
            if (! $this->db->fieldExists($field, 'tenants')) {
                $this->forge->addColumn('tenants', [
                    $field => $definition,
                ]);
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('tenants')) {
            return;
        }

        foreach (['contact', 'email', 'description'] as $field) {
            if ($this->db->fieldExists($field, 'tenants')) {
                $this->forge->dropColumn('tenants', $field);
            }
        }
    }
}
