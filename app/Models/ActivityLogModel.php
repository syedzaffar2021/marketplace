<?php

namespace App\Models;

class ActivityLogModel extends TenantAwareModel
{
    protected $table            = 'activity_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'tenant_id',
        'actor_user_id',
        'action',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];
    protected $useTimestamps = false;
}
