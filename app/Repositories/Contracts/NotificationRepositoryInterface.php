<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Notification;

interface NotificationRepositoryInterface
{
    public function create(int $userId, ?int $bugId, string $type, string $message): void;

    /** @return list<Notification> Newest first. */
    public function latestFor(int $userId, int $limit): array;

    public function unreadCount(int $userId): int;

    /** Marks one notification as read, only if it belongs to $userId. */
    public function markRead(int $id, int $userId): void;

    public function markAllRead(int $userId): void;

    /** Opening a bug marks the user's notifications about it as read. */
    public function markReadForBug(int $userId, int $bugId): void;
}
