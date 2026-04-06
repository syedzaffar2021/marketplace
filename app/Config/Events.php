<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;
use CodeIgniter\Shield\Entities\User;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

Events::on('pre_system', static function (): void {
    // Skip application initialization during CLI (migrations, commands, etc.)
    if (is_cli()) {
        return;
    }
    
    if (ENVIRONMENT !== 'testing') {
        if (ini_get('zlib.output_compression')) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);

        /**
         * With the below we can use:
         * // In a controller
         * $user = $app->getUser();
         * $menus = $app->getMenus();
         * $settings = $app->getSettings();
         * 
         * // In a view
         * <?php $app = service('applicationService'); ?>
         * <?= esc($app->getUser()['email'] ?? '') ?>
         * 
         */
        try {
            service('applicationService');
        } catch (\Exception $e) {
            // Silently handle errors when tables don't exist
            log_message('debug', 'ApplicationService error: ' . $e->getMessage());
        }
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

Events::on('login', static function ($user): void {
    if (! $user instanceof User) {
        return;
    }

    try {
        service('activityLogService')->log(
            'user_login',
            sprintf('%s logged in', $user->username ?? ('User #' . $user->id)),
            (int) $user->id
        );
    } catch (\Throwable $e) {
        log_message('debug', 'Activity log login hook failed: ' . $e->getMessage());
    }
});

Events::on('logout', static function ($user): void {
    if (! $user instanceof User) {
        return;
    }

    try {
        service('activityLogService')->log(
            'user_logout',
            sprintf('%s logged out', $user->username ?? ('User #' . $user->id)),
            (int) $user->id
        );
    } catch (\Throwable $e) {
        log_message('debug', 'Activity log logout hook failed: ' . $e->getMessage());
    }
});
