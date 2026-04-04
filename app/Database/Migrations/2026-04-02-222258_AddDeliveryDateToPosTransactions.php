<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryDateToPosTransactions extends Migration
{
    public function up()
    {
        // Add delivery_date column
        $this->forge->addColumn('pos_transactions', [
            'delivery_date' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'date'
            ]
        ]);

        // Modify the type enum to include 'advance_purchase'
        $this->db->query("ALTER TABLE pos_transactions MODIFY COLUMN type ENUM('sale', 'purchase', 'advance_purchase', 'advance_payment', 'payment_received') DEFAULT 'sale'");
    }

    public function down()
    {
        $this->forge->dropColumn('pos_transactions', 'delivery_date');
        // Revert the enum
        $this->db->query("ALTER TABLE pos_transactions MODIFY COLUMN type ENUM('sale', 'purchase', 'advance_payment', 'payment_received') DEFAULT 'sale'");
    }
}
