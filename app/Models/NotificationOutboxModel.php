<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationOutboxModel extends Model
{
    protected $table            = 'notification_outbox';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'tenant_id',
        'type',
        'channel',
        'recipient',
        'payload',
        'dedupe_key',
        'status',
        'attempts',
        'scheduled_at',
        'last_error',
        'sent_at',
    ];
}
