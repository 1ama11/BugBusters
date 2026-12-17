<?php

declare(strict_types=1);

namespace App\Models;

final class Comment
{
    public const MAX_LENGTH = 1000;

    public function __construct(
        public readonly int $id,
        public readonly int $bugId,
        public readonly int $userId,
        public readonly string $body,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
        public readonly ?string $authorName = null,
        public readonly ?string $authorRole = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['bug_id'],
            (int) $row['user_id'],
            (string) $row['body'],
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null,
            $row['author_name'] ?? null,
            $row['author_role'] ?? null,
        );
    }

    public function wasEdited(): bool
    {
        return $this->updatedAt !== null && $this->createdAt !== null && $this->updatedAt > $this->createdAt;
    }
}
