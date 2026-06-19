<?php

namespace App\Models;

class CustomerModel extends TenantAwareModel
{
    protected $table = 'customers';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tenant_id', 'name', 'mobile', 'opening_total', 'opening_paid', 'total_purchases', 'total_paid', 'balance', 'created_at', 'updated_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function findBySaleIdentity(?string $name, ?string $mobile): ?array
    {
        $customerName = (string) $name;
        $customerMobile = (string) $mobile;
        $tenantId = service('tenantContext')->id();

        if ($tenantId === null || ($customerName === '' && $customerMobile === '')) {
            return null;
        }

        if ($customerMobile === '') {
            return $this->db->query(
                "SELECT id, name, mobile
                 FROM customers
                 WHERE tenant_id = ?
                   AND name = ?
                   AND (mobile IS NULL OR TRIM(mobile) = '')
                 ORDER BY id ASC
                 LIMIT 1",
                [$tenantId, $customerName]
            )->getRowArray() ?: null;
        }

        return $this->db->query(
            "SELECT id, name, mobile
             FROM customers
             WHERE tenant_id = ?
               AND name = ?
               AND mobile = ?
             ORDER BY id ASC
             LIMIT 1",
            [$tenantId, $customerName, $customerMobile]
        )->getRowArray() ?: null;
    }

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
