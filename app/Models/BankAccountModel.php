<?php

namespace App\Models;

class BankAccountModel extends TenantAwareModel
{
    protected $table = 'bank_accounts';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tenant_id', 'name', 'type', 'account_number', 'balance'];
    protected $useTimestamps = true;
    protected $returnType = 'array';
}
