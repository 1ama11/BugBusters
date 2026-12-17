<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Repositories\Contracts\NotificationRepositoryInterface;

/** Collects created notifications as plain arrays. */
final class InMemoryNotificationRepository implements NotificationRepositoryInterface
{
    /** @var list<array{user_id: int, bug_id: ?int, type: string, message: string, read: bool}> */
    public array $created = [];

    public function create(int $userId, ?int $bugId, string $type, string $message): void
    {
        $this->created[] = ['user_id' => $userId, 'bug_id' => $bugId, 'type' => $type, 'message' => $message, 'read' => false];
    }

    public function latestFor(int $userId, int $limit): array
    {
        return [];
    }

    public function unreadCount(int $userId): int
    {
        return count(array_filter($this->created, static fn ($n) => $n['user_id'] === $userId && !$n['read']));
    }

    public function markRead(int $id, int $userId): void
    {
    }

    public function markAllRead(int $userId): void
    {
        foreach ($this->created as &$n) {
            if ($n['user_id'] === $userId) {
                $n['read'] = true;
            }
        }
    }

    public function markReadForBug(int $userId, int $bugId): void
    {
    }

    /** @return list<int> who received a notification of this type */
    public function recipients(string $type): array
    {
        return array_values(array_map(static fn ($n) => $n['user_id'], array_filter($this->created, static fn ($n) => $n['type'] === $type)));
    }
}
