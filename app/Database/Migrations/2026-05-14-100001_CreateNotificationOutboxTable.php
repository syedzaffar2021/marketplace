<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNotificationOutboxTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('notification_outbox')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'type' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'channel' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'recipient' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'payload' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'dedupe_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'default'    => 'pending',
            ],
            'attempts' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'scheduled_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_error' => [
                'type' => 'VARCHAR',
                'constraint' => 500,
                'null' => true,
            ],
            'sent_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'dedupe_key'], false, true, 'notification_outbox_tenant_dedupe');
        $this->forge->addKey(['status', 'scheduled_at'], false, false, 'notification_outbox_status_sched');
        $this->forge->addKey('tenant_id');
        $this->forge->createTable('notification_outbox', true);
    }

    public function down()
    {
        $this->forge->dropTable('notification_outbox', true);
    }
}
