<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerModel extends Model
{
    protected $table = 'customers';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'mobile', 'total_purchases', 'total_paid', 'balance', 'created_at', 'updated_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function updateBalance(int $id, float $total, float $paid)
    {
        $customer = $this->find($id);
        if (!$customer) {
            return false;
        }

        $customer['total_purchases'] = (float) $customer['total_purchases'] + $total;
        $customer['total_paid'] = (float) $customer['total_paid'] + $paid;
        $customer['balance'] = (float) $customer['balance'] + ($total - $paid);

        return $this->update($id, $customer);
    }
}
