<?php

namespace App\Models;

class PosTransactionModel extends TenantAwareModel
{
    protected $table = 'pos_transactions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tenant_id', 'type', 'prev_transaction_id', 'product_id', 'company_id', 'customer_id', 'quantity', 'unit', 'rate', 'items', 'total', 'paid', 'remaining', 'payment_method', 'bank_account_id', 'pre_booking', 'delivery_status', 'storefront_order', 'transport_fee_paid', 'remarks', 'date', 'delivery_date', 'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function applyPeriodFilter(\CodeIgniter\Database\BaseBuilder $builder, ?string $period = null): void
    {
        if ($period === 'today') {
            $builder->where('date >=', date('Y-m-d 00:00:00'))
                    ->where('date <=', date('Y-m-d 23:59:59'));
        } elseif ($period === 'week') {
            $builder->where('date >=', date('Y-m-d H:i:s', strtotime('-7 days')));
        } elseif ($period === 'month') {
            $builder->where('date >=', date('Y-m-01 00:00:00'));
        } elseif ($period === 'year') {
            $builder->where('date >=', date('Y-01-01 00:00:00'));
        }
    }

    public function getByType(string $type, ?string $period = null): array
    {
        $builder = $this->builder()->where('type', $type);
        $this->applyPeriodFilter($builder, $period);
        return $builder->get()->getResultArray();
    }

    public function getByTypes(array $types, ?string $period = null): array
    {
        $builder = $this->builder()->whereIn('type', $types);
        $this->applyPeriodFilter($builder, $period);
        return $builder->get()->getResultArray();
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\CustomerModel', 'customer_id', 'id');
    }
}
