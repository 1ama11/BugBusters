<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

/**
 * Who is signed in. Only the user id is kept in the session; the user is re-read from
 * the database on every request, so a deactivated or demoted user loses access at once.
 */
final class Auth
{
    private const SESSION_KEY = '_user_id';

    private static ?UserRepositoryInterface $users = null;
    private static ?User $user = null;
    private static bool $loaded = false;

    /** @var array<string, mixed> */
    private static array $preferences = [];

    public static function init(UserRepositoryInterface $users): void
    {
        self::$users = $users;
        self::$loaded = false;
        self::$user = null;
    }

    public static function user(): ?User
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get(self::SESSION_KEY);
            $user = is_int($id) && self::$users !== null ? self::$users->find($id) : null;
            if ($user !== null && !$user->isActive()) {
                self::logout(); // deactivated while signed in
                $user = null;
            }
            self::$user = $user;
            self::$preferences = $user !== null ? self::$users->preferences($user->id) : [];
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(User $user): void
    {
        Session::regenerate(); // new session id: prevents session fixation
        Session::set(self::SESSION_KEY, $user->id);
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$preferences = [];
        self::$loaded = true;
    }

    /** Reload after the user edits their profile or preferences. */
    public static function refresh(): void
    {
        self::$loaded = false;
    }

    public static function preference(string $key, mixed $default = null): mixed
    {
        self::user();
        return self::$preferences[$key] ?? $default;
    }
}
