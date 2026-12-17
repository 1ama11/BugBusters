<?php

declare(strict_types=1);

/*
 * PHPUnit bootstrap: Composer autoloading (App\ and Tests\) plus an empty fake session.
 * Unit tests never touch MySQL: services get the in-memory repositories from tests/Fakes.
 */
require __DIR__ . '/../vendor/autoload.php';

$_SESSION = [];
date_default_timezone_set('UTC');
