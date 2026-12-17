<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Repositories\Contracts\LoginAttemptRepositoryInterface;
use PDO;

final class PdoLoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function countRecent(string $email, string $ip, int $minutes): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)'
        );
        $stmt->execute([strtolower($email), $ip, $minutes]);
        return (int) $stmt->fetchColumn();
    }

    public function add(string $email, string $ip): void
    {
        $this->pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')->execute([strtolower($email), $ip]);
    }

    public function clear(string $email, string $ip): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?')->execute([strtolower($email), $ip]);
    }
}
