<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Repositories\Contracts\LoginAttemptRepositoryInterface;

/** Failed logins per "email|ip" (the time window is not simulated: every attempt counts). */
final class InMemoryLoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    /** @var array<string, int> */
    public array $failures = [];

    public function countRecent(string $email, string $ip, int $minutes): int
    {
        return $this->failures["$email|$ip"] ?? 0;
    }

    public function add(string $email, string $ip): void
    {
        $this->failures["$email|$ip"] = ($this->failures["$email|$ip"] ?? 0) + 1;
    }

    public function clear(string $email, string $ip): void
    {
        unset($this->failures["$email|$ip"]);
    }
}
