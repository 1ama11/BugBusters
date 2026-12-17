<?php

declare(strict_types=1);

namespace App\Models;

final class Project
{
    public const STATUSES = ['Active', 'On Hold', 'Completed'];

    /**
     * @param list<int> $memberIds
     */
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly string $description,
        public readonly string $status,
        public readonly int $managerId,
        public readonly ?string $managerName = null,
        public readonly array $memberIds = [],
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row, array $memberIds = []): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['project_key'],
            (string) $row['name'],
            (string) $row['description'],
            (string) $row['status'],
            (int) $row['manager_id'],
            $row['manager_name'] ?? null,
            array_map('intval', $memberIds),
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null,
        );
    }

    public function displayId(): string
    {
        return display_id('PROJ', $this->id);
    }
}
