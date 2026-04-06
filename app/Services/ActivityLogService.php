<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use CodeIgniter\HTTP\IncomingRequest;

class ActivityLogService
{
    protected ActivityLogModel $logs;
    protected string $table = 'activity_logs';

    public function __construct(?ActivityLogModel $logs = null)
    {
        $this->logs = $logs ?? new ActivityLogModel();
    }

    public function log(string $action, string $description, ?int $actorUserId = null): bool
    {
        if (! $this->logs->db->tableExists($this->table)) {
            return false;
        }

        $request = service('request');

        if ($actorUserId === null && function_exists('auth')) {
            $actorUserId = auth()->user()?->id;
        }

        $ipAddress = null;
        $userAgent = null;

        if ($request instanceof IncomingRequest) {
            $ipAddress = $request->getIPAddress();
            $userAgent = substr((string) $request->getUserAgent(), 0, 255);
        }

        return $this->logs->insert([
            'actor_user_id' => $actorUserId,
            'action'        => strtolower(trim($action)),
            'description'   => trim($description),
            'ip_address'    => $ipAddress,
            'user_agent'    => $userAgent,
            'created_at'    => date('Y-m-d H:i:s'),
        ]) !== false;
    }

    public function getEntries(): array
    {
        if (! $this->logs->db->tableExists($this->table)) {
            return [];
        }

        return $this->logs
            ->select('activity_logs.*, users.username AS actor_username')
            ->join('users', 'users.id = activity_logs.actor_user_id', 'left')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->findAll();
    }
}
