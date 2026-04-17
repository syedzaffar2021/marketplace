<?php

// app/Models/PettyCashModel.php
namespace App\Models;
use CodeIgniter\Model;

class PettyCashModel extends Model {
    protected $table = 'petty_cash';
    protected $primaryKey = 'id';
    protected $allowedFields = ['voucher_no', 'transaction_date', 'description', 'type', 'amount', 'category'];

    // Helper to calculate current balance
    public function getBalance() {
        $credits = $this->where('type', 'credit')->selectSum('amount')->get()->getRow()->amount ?? 0;
        $debits = $this->where('type', 'debit')->selectSum('amount')->get()->getRow()->amount ?? 0;
        return $credits - $debits;
    }
}
