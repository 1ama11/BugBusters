<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public const ROLE_ADMIN = 'Admin';
    public const ROLE_PM = 'Project Manager';
    public const ROLE_TESTER = 'Tester';
    public const ROLE_DEVELOPER = 'Developer';

    /** All roles in display order (NFR-18: defined once, reused everywhere). */
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_PM, self::ROLE_TESTER, self::ROLE_DEVELOPER];

    /** Roles a visitor may pick when registering (UR-1.2): never Admin. */
    public const PUBLIC_ROLES = [self::ROLE_DEVELOPER, self::ROLE_TESTER, self::ROLE_PM];

    public const STATUSES = ['Active', 'Inactive'];

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly string $role,
        public readonly string $status,
        public readonly ?string $jobTitle = null,
        public readonly ?string $lastLoginAt = null,
        public readonly ?string $createdAt = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            (string) ($row['password_hash'] ?? ''),
            (string) $row['role'],
            (string) $row['status'],
            $row['job_title'] ?? null,
            $row['last_login_at'] ?? null,
            $row['created_at'] ?? null,
        );
    }

    public function displayId(): string
    {
        return display_id('USER', $this->id);
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
