<?php

namespace App\Controllers;

use App\Services\ActivityLogService;
use CodeIgniter\HTTP\ResponseInterface;

class ActivityLog extends BaseController
{
    protected ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->activityLogs = service('activityLogService') ?? new ActivityLogService();
    }

    public function index(): string
    {
        return view('pages/activity_log', [
            'title' => 'Activity Log',
        ]);
    }

    public function data(): ResponseInterface
    {
        $rows = array_map(static function (array $row): array {
            $row['actor_label'] = $row['actor_username'] ?: 'System';
            return $row;
        }, $this->activityLogs->getEntries());

        return $this->response->setJSON([
            'data' => $rows,
        ]);
    }
}
