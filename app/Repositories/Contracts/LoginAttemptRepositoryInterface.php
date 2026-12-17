<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface LoginAttemptRepositoryInterface
{
    /** Failed attempts for this email + IP within the last $minutes. */
    public function countRecent(string $email, string $ip, int $minutes): int;

    public function add(string $email, string $ip): void;

    public function clear(string $email, string $ip): void;
}
