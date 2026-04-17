<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePettyCashTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'voucher_no' => [
                'type'           => 'VARCHAR',
                'constraint'     => '20',
                'null'           => false,
            ],
            'transaction_date' => [
                'type'           => 'DATE',
                'null'           => false,
            ],
            'description' => [
                'type'           => 'VARCHAR',
                'constraint'     => '255',
                'null'           => false,
            ],
            'type' => [
                'type'           => 'ENUM',
                'constraint'     => ['credit', 'debit'],
                'null'           => false,
            ],
            'amount' => [
                'type'           => 'DECIMAL',
                'constraint'     => '10,2',
                'null'           => false,
                'default'        => 0.00,
            ],
            'category' => [
                'type'           => 'VARCHAR',
                'constraint'     => '100',
                'null'           => true,
            ],
            'created_at' => [
                'type'           => 'DATETIME',
                'null'           => true,
            ],
        ]);

        $this->forge->addKey('id', true); // Primary Key
        $this->forge->createTable('petty_cash');
    }

    public function down()
    {
        $this->forge->dropTable('petty_cash');
    }
}