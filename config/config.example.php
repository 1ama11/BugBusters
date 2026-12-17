<?php

declare(strict_types=1);

/*
 * Copy this file to config/config.php and adjust it for your machine.
 * config/config.php is git-ignored, so real credentials are never committed.
 * The defaults below match a fresh XAMPP install (MySQL root user, empty password).
 */
return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'bugtrack',
        'test_name' => 'bugtrack_test',
        'user'     => 'root',
        'password' => '',
    ],
    'app' => [
        // Base path when the app is not served from the web root, e.g. '/bugtrack' (no trailing slash).
        'base_path' => '',
        // Show PHP error details in the browser. Set to false outside development.
        'debug'     => true,
    ],
    'uploads_dir' => dirname(__DIR__) . '/storage/uploads',
    'logs_dir'    => dirname(__DIR__) . '/storage/logs',
];
