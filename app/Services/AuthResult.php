<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/** Outcome of a sign-in attempt. */
final class AuthResult
{
    public const SUCCESS = 'success';
    public const INVALID = 'invalid';       // unknown email or wrong password (one generic message)
    public const INACTIVE = 'inactive';     // FR-2.13
    public const THROTTLED = 'throttled';   // too many failures

    private function __construct(public readonly string $status, public readonly ?User $user = null)
    {
    }

    public static function success(User $user): self
    {
        return new self(self::SUCCESS, $user);
    }

    public static function failure(string $status): self
    {
        return new self($status);
    }

    public function succeeded(): bool
    {
        return $this->status === self::SUCCESS;
    }

    public function message(): string
    {
        return match ($this->status) {
            self::SUCCESS   => 'Welcome back!',
            self::INACTIVE  => 'This account is inactive. Please contact an administrator.',
            self::THROTTLED => 'Too many failed sign-in attempts. Please wait 15 minutes and try again.',
            default         => 'Incorrect email or password.',
        };
    }
}
