<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryDateToPosTransactions extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pos_transactions')) {
            return;
        }

        if (! $this->db->fieldExists('delivery_date', 'pos_transactions')) {
            $this->forge->addColumn('pos_transactions', [
                'delivery_date' => [
                    'type' => 'DATE',
                    'null' => true,
                    'after' => 'date'
                ]
            ]);
        }

        $this->db->query("ALTER TABLE pos_transactions MODIFY COLUMN type ENUM('sale', 'purchase', 'advance_purchase', 'advance_payment', 'payment_received') DEFAULT 'sale'");
    }

    public function down()
    {
        if (! $this->db->tableExists('pos_transactions')) {
            return;
        }

        if ($this->db->fieldExists('delivery_date', 'pos_transactions')) {
            $this->forge->dropColumn('pos_transactions', 'delivery_date');
        }

        $this->db->query("ALTER TABLE pos_transactions MODIFY COLUMN type ENUM('sale', 'purchase', 'advance_payment', 'payment_received') DEFAULT 'sale'");
    }
}
