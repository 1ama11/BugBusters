<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Runs several writes as one unit: all succeed or none do (NFR-13).
 * BugService uses it so a bug change and its history entry are saved together.
 */
interface Transaction
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(callable $work): mixed;
}
