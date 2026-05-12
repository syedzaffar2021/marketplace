<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBankAccountsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => '255'],
            'type' => ['type' => 'ENUM', 'constraint' => ['bank', 'easypaisa', 'jazzcash'], 'default' => 'bank'],
            'account_number' => ['type' => 'VARCHAR', 'constraint' => '100', 'null' => true],
            'balance' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('bank_accounts', true);
    }

    public function down()
    {
        $this->forge->dropTable('bank_accounts', true);
    }
}
