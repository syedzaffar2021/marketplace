<?php

namespace App\Controllers\Pos;

class SeedController extends BasePosController
{
    public function asmashah()
    {
        if (ENVIRONMENT === 'production') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        $tenantId = $this->tenantId();

        foreach (['pos_transactions', 'products', 'companies', 'customers'] as $table) {
            $builder = $db->table($table);
            if ($tenantId !== null && $db->fieldExists('tenant_id', $table)) {
                $builder->where('tenant_id', $tenantId);
            }
            $builder->delete();
        }

        $products = [
            ['name' => '3 Sutar', 'category' => 'steel', 'unit' => 'kg', 'stock' => 5000, 'cost_rate' => 58000, 'sale_rate' => 62],
            ['name' => '4 Sutar', 'category' => 'steel', 'unit' => 'kg', 'stock' => 4500, 'cost_rate' => 60000, 'sale_rate' => 64],
            ['name' => 'Cherat Cement', 'category' => 'cement', 'unit' => 'bag', 'stock' => 300, 'cost_rate' => 350, 'sale_rate' => 380],
            ['name' => 'Lucky Cement', 'category' => 'cement', 'unit' => 'bag', 'stock' => 250, 'cost_rate' => 355, 'sale_rate' => 385],
            ['name' => 'Building Wire', 'category' => 'other', 'unit' => 'kg', 'stock' => 500, 'cost_rate' => 100, 'sale_rate' => 110],
        ];

        foreach ($products as $product) {
            $this->productModel->insert($product);
        }

        $companies = [
            ['name' => 'Mughal Steel', 'contact' => '0333-1234567', 'address' => 'Lahore'],
            ['name' => 'Agha Steel', 'contact' => '0333-7654321', 'address' => 'Karachi'],
        ];

        foreach ($companies as $company) {
            $this->companyModel->insert($company);
        }

        $customers = [
            ['name' => 'Haji Bashir', 'mobile' => '0300-1112223'],
            ['name' => 'Contractor Yusuf', 'mobile' => '0312-4445556'],
        ];

        foreach ($customers as $customer) {
            $this->customerModel->insert($customer);
        }

        $transactions = [
            ['type' => 'sale', 'product_id' => 1, 'company_id' => null, 'customer_id' => 1, 'quantity' => 100, 'unit' => 'kg', 'rate' => 62, 'total' => 6200, 'paid' => 6200, 'remaining' => 0, 'remarks' => 'Steel sale', 'date' => date('Y-m-d H:i:s')],
            ['type' => 'purchase', 'product_id' => 3, 'company_id' => 1, 'customer_id' => null, 'quantity' => 50, 'unit' => 'bag', 'rate' => 350, 'total' => 17500, 'paid' => 17500, 'remaining' => 0, 'remarks' => 'Cement purchase', 'date' => date('Y-m-d H:i:s')],
        ];

        foreach ($transactions as $transaction) {
            $this->transactionModel->insert($transaction);
        }

        return $this->response->setJSON([
            'success' => true,
            'products' => $this->productModel->findAll(),
            'companies' => $this->companyModel->findAll(),
            'customers' => $this->customerModel->findAll(),
            'transactions' => $this->transactionModel->findAll(),
        ]);
    }
}
