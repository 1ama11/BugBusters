<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

/** Users and their preferences kept in arrays. Only what the services use is implemented. */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    public array $users = [];
    /** @var array<int, array<string, mixed>> */
    public array $preferences = [];
    /** @var list<int> */
    public array $logins = [];
    /** @var list<int> ids that have bugs, comments or projects */
    public array $withActivity = [];

    public const DEFAULT_PREFERENCES = [
        'notify_bug_assigned' => 1, 'notify_status_changed' => 1, 'notify_new_comment' => 1,
        'notify_project_updates' => 0, 'notify_weekly_summary' => 0, 'notify_channel' => 'in-app',
    ];

    public function add(User ...$users): self
    {
        foreach ($users as $user) {
            $this->users[$user->id] = $user;
        }
        return $this;
    }

    public function find(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if (strtolower($user->email) === strtolower($email)) {
                return $user;
            }
        }
        return null;
    }

    public function search(array $filters, string $sort = 'name', string $direction = 'asc'): array
    {
        return array_values($this->users);
    }

    public function listByRoles(array $roles, bool $activeOnly = true): array
    {
        return array_values(array_filter($this->users, static fn (User $u) => in_array($u->role, $roles, true) && (!$activeOnly || $u->isActive())));
    }

    public function create(array $data): int
    {
        $id = $this->users === [] ? 1 : max(array_keys($this->users)) + 1;
        $this->users[$id] = new User($id, $data['name'], $data['email'], $data['password_hash'], $data['role'], 'Active');
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $u = $this->users[$id];
        $this->users[$id] = new User($id, $data['name'] ?? $u->name, $u->email, $data['password_hash'] ?? $u->passwordHash,
            $data['role'] ?? $u->role, $data['status'] ?? $u->status, array_key_exists('job_title', $data) ? $data['job_title'] : $u->jobTitle);
    }

    public function delete(int $id): void
    {
        unset($this->users[$id]);
    }

    public function hasActivity(int $id): bool
    {
        return in_array($id, $this->withActivity, true);
    }

    public function countActiveAdmins(): int
    {
        return count(array_filter($this->users, static fn (User $u) => $u->isAdmin() && $u->isActive()));
    }

    public function recordLogin(int $id): void
    {
        $this->logins[] = $id;
    }

    public function stats(): array
    {
        return [];
    }

    public function preferences(int $userId): array
    {
        return ($this->preferences[$userId] ?? []) + self::DEFAULT_PREFERENCES;
    }

    public function savePreferences(int $userId, array $preferences): void
    {
        $this->preferences[$userId] = $preferences + ($this->preferences[$userId] ?? []);
    }
}
