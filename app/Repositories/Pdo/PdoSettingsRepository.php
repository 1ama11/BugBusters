<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Repositories\Contracts\SettingsRepositoryInterface;
use PDO;

final class PdoSettingsRepository implements SettingsRepositoryInterface
{
    /** @var array<string, string>|null Cached for the rest of the request. */
    private ?array $cache = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        if ($this->cache === null) {
            $rows = $this->pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
            $this->cache = array_merge(self::DEFAULTS, $rows);
        }
        return $this->cache;
    }

    public function save(array $values): void
    {
        // Only known keys are stored
        $values = array_intersect_key($values, self::DEFAULTS);
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($values as $key => $value) {
            $stmt->execute([$key, (string) $value]);
        }
        $this->cache = null;
    }
}
