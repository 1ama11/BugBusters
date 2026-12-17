<?php

declare(strict_types=1);

namespace App\Core;

/**
 * One-time messages shown after a redirect ("Bug saved", "Wrong password", ...).
 * Types: success | error | warning | info (same as the Phase I toasts).
 */
final class Flash
{
    public static function set(string $type, string $message): void
    {
        $messages = Session::get('_flash', []);
        $messages[] = ['type' => $type, 'message' => $message];
        Session::set('_flash', $messages);
    }

    /** @return list<array{type: string, message: string}> */
    public static function pull(): array
    {
        return Session::pull('_flash', []);
    }
}
