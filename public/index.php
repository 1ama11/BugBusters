<?php

declare(strict_types=1);

/*
 * Front controller: EVERY request enters here (Apache rewrites to this file through .htaccess).
 * It loads the app, then lets the Router pick the controller.
 */

// With `php -S localhost:8000 -t public`, let the built-in server send real files (CSS, JS, images) itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

(new App\Core\App())->run();
