<?php

declare(strict_types=1);

namespace App\Models;

final class Notification
{
    public const TYPE_BUG_ASSIGNED = 'bug_assigned';
    public const TYPE_STATUS_CHANGED = 'status_changed';
    public const TYPE_NEW_COMMENT = 'new_comment';
    public const TYPE_TEST = 'test';

    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly ?int $bugId,
        public readonly string $type,
        public readonly string $message,
        public readonly bool $isRead,
        public readonly ?string $createdAt = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            isset($row['bug_id']) ? (int) $row['bug_id'] : null,
            (string) $row['type'],
            (string) $row['message'],
            (bool) $row['is_read'],
            $row['created_at'] ?? null,
        );
    }
}
