<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnsureTenantSchemaColumns extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('tenants')) {
            if (! $this->db->fieldExists('is_active', 'tenants')) {
                $this->forge->addColumn('tenants', [
                    'is_active' => [
                        'type'    => 'TINYINT',
                        'default' => 1,
                        'after'   => 'slug',
                    ],
                ]);
            }

            foreach (['created_at', 'updated_at'] as $field) {
                if (! $this->db->fieldExists($field, 'tenants')) {
                    $this->forge->addColumn('tenants', [
                        $field => [
                            'type' => 'DATETIME',
                            'null' => true,
                        ],
                    ]);
                }
            }

            $this->db->table('tenants')
                ->groupStart()
                    ->where('is_active', null)
                    ->orWhere('is_active', '')
                ->groupEnd()
                ->update(['is_active' => 1]);
        }

        if ($this->db->tableExists('user_tenants')) {
            if (! $this->db->fieldExists('is_owner', 'user_tenants')) {
                $this->forge->addColumn('user_tenants', [
                    'is_owner' => [
                        'type'    => 'TINYINT',
                        'default' => 0,
                        'after'   => 'tenant_id',
                    ],
                ]);
            }

            if (! $this->db->fieldExists('created_at', 'user_tenants')) {
                $this->forge->addColumn('user_tenants', [
                    'created_at' => [
                        'type' => 'DATETIME',
                        'null' => true,
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('user_tenants')) {
            foreach (['created_at', 'is_owner'] as $field) {
                if ($this->db->fieldExists($field, 'user_tenants')) {
                    $this->forge->dropColumn('user_tenants', $field);
                }
            }
        }

        if ($this->db->tableExists('tenants')) {
            foreach (['updated_at', 'created_at', 'is_active'] as $field) {
                if ($this->db->fieldExists($field, 'tenants')) {
                    $this->forge->dropColumn('tenants', $field);
                }
            }
        }
    }
}
