<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTenantSettingsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('tenant_settings')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'setting_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'setting_value' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'setting_key'], false, true, 'tenant_settings_tenant_key');
        $this->forge->addKey('tenant_id');
        $this->forge->createTable('tenant_settings', true);
    }

    public function down()
    {
        $this->forge->dropTable('tenant_settings', true);
    }
}
