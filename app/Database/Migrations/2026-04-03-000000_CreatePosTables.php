<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePosTables extends Migration
{
    public function up()
    {
        // products
        $this->forge->addField([
            'id' => [ 'type' => 'INT', 'unsigned' => true, 'auto_increment' => true ],
            'name' => [ 'type' => 'VARCHAR', 'constraint' => '255' ],
            'category' => [ 'type' => 'ENUM', 'constraint' => ['steel', 'cement', 'other'], 'default' => 'other' ],
            'unit' => [ 'type' => 'VARCHAR', 'constraint' => '50', 'default' => 'piece' ],
            'stock' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'cost_rate' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'sale_rate' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'created_at' => [ 'type' => 'DATETIME', 'null' => true ],
            'updated_at' => [ 'type' => 'DATETIME', 'null' => true ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('products', true);

        // companies
        $this->forge->addField([
            'id' => [ 'type' => 'INT', 'unsigned' => true, 'auto_increment' => true ],
            'name' => [ 'type' => 'VARCHAR', 'constraint' => '255' ],
            'contact' => [ 'type' => 'VARCHAR', 'constraint' => '100', 'null' => true ],
            'address' => [ 'type' => 'VARCHAR', 'constraint' => '255', 'null' => true ],
            'created_at' => [ 'type' => 'DATETIME', 'null' => true ],
            'updated_at' => [ 'type' => 'DATETIME', 'null' => true ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('companies', true);

        // customers
        $this->forge->addField([
            'id' => [ 'type' => 'INT', 'unsigned' => true, 'auto_increment' => true ],
            'name' => [ 'type' => 'VARCHAR', 'constraint' => '255' ],
            'mobile' => [ 'type' => 'VARCHAR', 'constraint' => '50', 'null' => true ],
            'total_purchases' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'total_paid' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'balance' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'created_at' => [ 'type' => 'DATETIME', 'null' => true ],
            'updated_at' => [ 'type' => 'DATETIME', 'null' => true ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('customers', true);

        // transactions
        $this->forge->addField([
            'id' => [ 'type' => 'INT', 'unsigned' => true, 'auto_increment' => true ],
            'type' => [ 'type' => 'ENUM', 'constraint' => ['sale', 'purchase', 'advance_purchase', 'advance_payment', 'payment_received'], 'default' => 'sale' ],
            'product_id' => [ 'type' => 'INT', 'unsigned' => true, 'null' => true ],
            'company_id' => [ 'type' => 'INT', 'unsigned' => true, 'null' => true ],
            'customer_id' => [ 'type' => 'INT', 'unsigned' => true, 'null' => true ],
            'quantity' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'unit' => [ 'type' => 'VARCHAR', 'constraint' => '50', 'null' => true ],
            'rate' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'total' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'paid' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'remaining' => [ 'type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0 ],
            'remarks' => [ 'type' => 'TEXT', 'null' => true ],
            'date' => [ 'type' => 'DATETIME', 'null' => true ],
            'delivery_date' => [ 'type' => 'DATE', 'null' => true ],
            'created_at' => [ 'type' => 'DATETIME', 'null' => true ],
            'updated_at' => [ 'type' => 'DATETIME', 'null' => true ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pos_transactions', true);
    }

    public function down()
    {
        $this->forge->dropTable('pos_transactions', true);
        $this->forge->dropTable('customers', true);
        $this->forge->dropTable('companies', true);
        $this->forge->dropTable('products', true);
    }
}
