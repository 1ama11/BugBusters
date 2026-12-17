<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Password rule (NFR-9, Table 7 plus a letter+digit rule): at least 8 characters,
 * with at least one letter and one digit.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /** Returns null when the password is acceptable, otherwise the message to show. */
    public static function check(string $password): ?string
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            return 'Password must be at least ' . self::MIN_LENGTH . ' characters.';
        }
        if (preg_match('/\p{L}/u', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
            return 'Password must contain at least one letter and one digit.';
        }
        return null;
    }
}
