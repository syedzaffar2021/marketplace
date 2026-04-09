<?php

namespace App\Models;

use CodeIgniter\Model;

class PosTransactionModel extends Model
{
    protected $table = 'pos_transactions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'type', 'prev_transaction_id', 'product_id', 'company_id', 'customer_id', 'quantity', 'unit', 'rate', 'items', 'total', 'paid', 'remaining', 'remarks', 'date', 'delivery_date', 'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    protected function applyPeriodFilter(self $builder, ?string $period = null): self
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
        
        return $builder;
    }

    public function getByType(string $type, ?string $period = null)
    {
        $builder = $this->where('type', $type);
        return $this->applyPeriodFilter($builder, $period)->findAll();
    }

    public function getByTypes(array $types, ?string $period = null): array
    {
        $builder = $this->whereIn('type', $types);
        return $this->applyPeriodFilter($builder, $period)->findAll();
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\CustomerModel', 'customer_id', 'id');
    }
}
