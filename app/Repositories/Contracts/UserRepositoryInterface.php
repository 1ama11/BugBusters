<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserRepositoryInterface
{
    public function find(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /**
     * @param array{q?: string, role?: string, status?: string} $filters
     * @return list<User>
     */
    public function search(array $filters, string $sort = 'name', string $direction = 'asc'): array;

    /** @return list<User> Users with one of these roles (active only by default). */
    public function listByRoles(array $roles, bool $activeOnly = true): array;

    /** @param array{name: string, email: string, password_hash: string, role: string, job_title?: ?string} $data */
    public function create(array $data): int;

    /** @param array<string, mixed> $data Allowed keys: name, job_title, role, status, password_hash */
    public function update(int $id, array $data): void;

    public function delete(int $id): void;

    /** Has the user reported, commented on or changed anything, or does the user manage a project? */
    public function hasActivity(int $id): bool;

    public function countActiveAdmins(): int;

    public function recordLogin(int $id): void;

    /** @return array{total: int, active: int, inactive: int, admins: int} */
    public function stats(): array;

    /** @return array<string, mixed> Row of user_preferences. */
    public function preferences(int $userId): array;

    /** @param array<string, mixed> $preferences */
    public function savePreferences(int $userId, array $preferences): void;
}
