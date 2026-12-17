<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Reads config/config.php once and gives access with dot keys: Config::get('db.host').
 */
final class Config
{
    /** @var array<string, mixed>|null */
    private static ?array $values = null;

    /** @param array<string, mixed> $values Used by tests to inject their own settings. */
    public static function set(array $values): void
    {
        self::$values = $values;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** @return array<string, mixed> */
    private static function all(): array
    {
        if (self::$values === null) {
            $file = dirname(__DIR__, 2) . '/config/config.php';
            if (!is_file($file)) {
                $file = dirname(__DIR__, 2) . '/config/config.example.php';
            }
            self::$values = require $file;
        }
        return self::$values;
    }
}
