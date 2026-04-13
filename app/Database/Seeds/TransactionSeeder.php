<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();
        
        // Ensure we have a customer and product
        $customer = $db->table('customers')->get(1)->getRowArray();
        if (!$customer) {
            $db->table('customers')->insert([
                'name' => 'Haji Bashir',
                'mobile' => '0300-1112223'
            ]);
            $customerId = $db->insertID();
        } else {
            $customerId = $customer['id'];
        }

        $product = $db->table('products')->get(1)->getRowArray();
        if (!$product) {
            $db->table('products')->insert([
                'name' => '3 Sutar',
                'category' => 'steel',
                'unit' => 'kg',
                'stock' => 5000,
                'sale_rate' => 62
            ]);
            $productId = $db->insertID();
        } else {
            $productId = $product['id'];
        }

        $db->table('pos_transactions')->insert([
            'type' => 'sale',
            'customer_id' => $customerId,
            'product_id' => $productId,
            'quantity' => 100,
            'unit' => 'kg',
            'rate' => 62,
            'total' => 6200,
            'paid' => 1000,
            'remaining' => 5200,
            'pre_booking' => 1,
            'delivery_date' => date('Y-m-d', strtotime('+7 days')),
            'date' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
