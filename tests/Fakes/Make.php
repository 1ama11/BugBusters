<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Bug;
use App\Models\User;

/** Small factories so tests can create models in one line. */
final class Make
{
    public static function user(int $id, string $role = User::ROLE_DEVELOPER, string $status = 'Active', string $password = 'Password123'): User
    {
        static $hashes = [];
        $hashes[$password] ??= password_hash($password, PASSWORD_DEFAULT, ['cost' => 4]); // low cost keeps tests fast
        return new User($id, "User $id", "user$id@example.com", $hashes[$password], $role, $status);
    }

    public static function bug(int $id = 1, string $status = 'Open', int $reportedBy = 2, ?int $assignedTo = null, array $extra = []): Bug
    {
        return new Bug(
            $id,
            $extra['project_id'] ?? 1,
            $extra['title'] ?? 'Login button does nothing',
            $extra['description'] ?? 'Steps: click Login',
            $extra['severity'] ?? 'High',
            $extra['priority'] ?? 'Medium',
            $status,
            $reportedBy,
            $assignedTo,
            $extra['deadline'] ?? null,
            '2026-12-01 10:00:00',
            '2026-12-01 10:00:00',
        );
    }
}
