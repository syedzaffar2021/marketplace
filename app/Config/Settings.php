<?php

namespace Config;

use CodeIgniter\Settings\Config\Settings as BaseSettings;
use App\Settings\TenantDatabaseHandler;

class Settings extends BaseSettings
{
    /**
     * The available handlers. The alias must
     * match a public class var here with the
     * settings array containing 'class'.
     *
     * @var string[]
     */
    public $handlers = ['database'];

    /**
     * Database handler settings.
     */
    public $database = [
        'class'     => TenantDatabaseHandler::class,
        'table'     => 'settings',
        'group'     => null,
        'writeable' => true,
    ];
}
