<?php

declare(strict_types=1);

namespace App\Core;

/**
 * CSRF protection: every form carries a secret token stored in the session.
 * A forged form on another site cannot know the token, so its POST is rejected.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function verify(?string $submitted): bool
    {
        $expected = Session::get(self::KEY);
        // hash_equals compares in constant time (no timing leaks)
        return is_string($expected) && $expected !== '' && is_string($submitted) && hash_equals($expected, $submitted);
    }
}
