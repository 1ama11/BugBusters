<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper around $_SESSION with secure cookie settings and an idle timeout.
 */
final class Session
{
    public static function start(int $idleTimeoutHours): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('BUGTRACK_SESSION');
        session_set_cookie_params([
            'lifetime' => 0,          // cookie ends when the browser closes
            'path'     => '/',
            'httponly' => true,       // JavaScript cannot read the session cookie
            'samesite' => 'Lax',      // cookie is not sent on cross-site POSTs
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        // Idle timeout from System settings (0 = never, FR-1.6)
        $last = $_SESSION['_last_activity'] ?? null;
        if ($idleTimeoutHours > 0 && $last !== null && time() - $last > $idleTimeoutHours * 3600) {
            self::destroy();
            session_start();
            Flash::set('warning', 'Your session expired. Please sign in again.');
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Get a value and remove it (used for one-time data such as old input). */
    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = self::get($key, $default);
        self::forget($key);
        return $value;
    }

    /** New session id after login, so a stolen pre-login id is useless (session fixation). */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            session_destroy();
        }
    }
}
