<?php

declare(strict_types=1);

/*
 * BugTrack installer (command line only).
 *
 *   C:\xampp\php\php.exe database/install.php
 *
 * 1. Copies config/config.example.php to config/config.php if it is missing.
 * 2. Creates the `bugtrack` and `bugtrack_test` databases.
 * 3. Loads schema.sql into both, and seed.sql into `bugtrack`.
 * Running it again resets the data to the demo state.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}

$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    copy($root . '/config/config.example.php', $configFile);
    echo "Created config/config.php from config.example.php\n";
}
$db = (require $configFile)['db'];

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], $db['port']),
        $db['user'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Cannot connect to MySQL: {$e->getMessage()}\nIs MySQL running in XAMPP?\n");
    exit(1);
}

$schema = (string) file_get_contents(__DIR__ . '/schema.sql');
$seed = (string) file_get_contents(__DIR__ . '/seed.sql');

foreach ([$db['name'] => true, $db['test_name'] => false] as $name => $withSeed) {
    // Database names come from our own config file, never from user input.
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$name`");
    $pdo->exec($schema);
    if ($withSeed) {
        $pdo->exec($seed);
    }
    $tables = $pdo->query('SHOW TABLES')->rowCount();
    echo "Database `$name`: $tables tables" . ($withSeed ? ', demo data loaded' : ', empty (for tests)') . "\n";
}

echo "\nDone. Demo accounts (password: Password123):\n";
echo "  admin@bugtracker.dev   (Admin)\n  pm@bugtracker.dev      (Project Manager)\n";
echo "  tester@bugtracker.dev  (Tester)\n  dev@bugtracker.dev     (Developer)\n";
