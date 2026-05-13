<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantSettingModel extends Model
{
    protected $table            = 'tenant_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'tenant_id',
        'setting_key',
        'setting_value',
    ];
}
