<?php
 
 namespace App\Database\Migrations;
 
 use CodeIgniter\Database\Migration;
 
 class AddPreBookingToPosTransactions extends Migration
 {
     public function up()
     {
         $this->forge->addColumn('pos_transactions', [
             'pre_booking' => [
                 'type'       => 'TINYINT',
                 'constraint' => 1,
                 'default'    => 0,
                 'after'      => 'remaining'
             ]
         ]);
     }
 
     public function down()
     {
         $this->forge->dropColumn('pos_transactions', 'pre_booking');
     }
 }
 
