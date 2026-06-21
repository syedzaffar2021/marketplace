<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTenantIdToSettings extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('settings') && !$this->db->fieldExists('tenant_id', 'settings')) {
            $this->forge->addColumn('settings', [
                'tenant_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                    'after'    => 'id',
                ],
            ]);
            $this->db->query('ALTER TABLE `settings` ADD INDEX `idx_settings_tenant_id` (`tenant_id`)');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('settings') && $this->db->fieldExists('tenant_id', 'settings')) {
            $this->db->query('ALTER TABLE `settings` DROP INDEX `idx_settings_tenant_id`');
            $this->forge->dropColumn('settings', 'tenant_id');
        }
    }
}
