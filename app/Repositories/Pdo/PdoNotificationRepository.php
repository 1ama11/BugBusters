<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\Notification;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use PDO;

final class PdoNotificationRepository implements NotificationRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, ?int $bugId, string $type, string $message): void
    {
        $this->pdo->prepare('INSERT INTO notifications (user_id, bug_id, type, message) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $bugId, $type, mb_substr($message, 0, 255)]);
    }

    public function latestFor(int $userId, int $limit): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit);
        $stmt->execute([$userId]);
        return array_map(Notification::fromRow(...), $stmt->fetchAll());
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markRead(int $id, int $userId): void
    {
        // user_id in the WHERE: nobody can mark another user's notification (IDOR)
        $this->pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
    }

    public function markReadForBug(int $userId, int $bugId): void
    {
        $this->pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND bug_id = ? AND is_read = 0')->execute([$userId, $bugId]);
    }
}
