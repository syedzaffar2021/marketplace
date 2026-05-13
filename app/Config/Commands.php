<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Commands extends BaseConfig
{
    public $commands = [
        'db:dump'                 => \App\Commands\DbDump::class,
        'notifications:dispatch' => \App\Commands\NotificationsDispatch::class,
        'notifications:enqueue'  => \App\Commands\NotificationsEnqueue::class,
    ];
}
