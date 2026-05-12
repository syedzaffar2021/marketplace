<?php

// app/Models/PettyCashModel.php
namespace App\Models;

class PettyCashModel extends TenantAwareModel {
    protected $table = 'petty_cash';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tenant_id', 'voucher_no', 'transaction_date', 'description', 'type', 'amount', 'category'];

    // Helper to calculate current balance
    public function getBalance() {
        $credits = $this->where('type', 'credit')->selectSum('amount')->get()->getRow()->amount ?? 0;
        $debits = $this->where('type', 'debit')->selectSum('amount')->get()->getRow()->amount ?? 0;
        return $credits - $debits;
    }
}
