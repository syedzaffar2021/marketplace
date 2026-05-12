<?php

namespace App\Models;

class CompanyModel extends TenantAwareModel
{
    protected $table = 'companies';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tenant_id', 'name', 'contact', 'address', 'created_at', 'updated_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';
}
