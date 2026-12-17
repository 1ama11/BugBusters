<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Core\Transaction;

/** Runs the work directly and counts how often a transaction was used. */
final class FakeTransaction implements Transaction
{
    public int $runs = 0;

    public function run(callable $work): mixed
    {
        $this->runs++;
        return $work();
    }
}
