<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table            = 'activity_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'actor_user_id',
        'action',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];
    protected $useTimestamps = false;
}
