<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bug;
use App\Models\Notification;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;

/**
 * Creates in-app notifications according to each user's preferences (FR-5.8, FR-7.6, FR-10.4, FR-10.5).
 * Email delivery is out of scope: users who chose "email" only receive no in-app copy,
 * and the Settings page explains this.
 */
final class NotificationService
{
    /** notification type => preference column that turns it on */
    private const PREFERENCE_FOR = [
        Notification::TYPE_BUG_ASSIGNED   => 'notify_bug_assigned',
        Notification::TYPE_STATUS_CHANGED => 'notify_status_changed',
        Notification::TYPE_NEW_COMMENT    => 'notify_new_comment',
    ];

    private const ALL_PREFERENCES = [
        'notify_bug_assigned', 'notify_status_changed', 'notify_new_comment', 'notify_project_updates', 'notify_weekly_summary',
    ];

    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    /** Notify one user unless they caused the event or turned this type off. Returns true if one was created. */
    public function notify(int $userId, ?int $bugId, string $type, string $message, ?int $actorId = null): bool
    {
        if ($userId === $actorId) {
            return false; // nobody is notified about their own action
        }
        $prefs = $this->users->preferences($userId);
        $column = self::PREFERENCE_FOR[$type] ?? null;
        if ($column !== null && empty($prefs[$column])) {
            return false;
        }
        if (!$this->wantsInApp($prefs)) {
            return false;
        }
        $this->notifications->create($userId, $bugId, $type, $message);
        return true;
    }

    public function bugAssigned(Bug $bug, int $assigneeId, User $actor): void
    {
        $this->notify($assigneeId, $bug->id, Notification::TYPE_BUG_ASSIGNED,
            "{$actor->name} assigned {$bug->displayId()} to you: {$bug->title}", $actor->id);
    }

    /** The reporter and the assignee hear about status changes (FR-6.5 + FR-10.4). */
    public function statusChanged(Bug $bug, string $newStatus, User $actor): void
    {
        foreach ($this->watchers($bug) as $userId) {
            $this->notify($userId, $bug->id, Notification::TYPE_STATUS_CHANGED,
                "{$actor->name} moved {$bug->displayId()} to {$newStatus}: {$bug->title}", $actor->id);
        }
    }

    /** FR-7.6: new comments on bugs the user reported or is assigned to. */
    public function commentAdded(Bug $bug, User $author): void
    {
        foreach ($this->watchers($bug) as $userId) {
            $this->notify($userId, $bug->id, Notification::TYPE_NEW_COMMENT,
                "{$author->name} commented on {$bug->displayId()}: {$bug->title}", $author->id);
        }
    }

    /**
     * FR-10.5 "Send test notification".
     * Returns 'sent', 'all_off' (every type turned off) or 'email_only' (email is out of scope).
     */
    public function sendTest(User $user): string
    {
        $prefs = $this->users->preferences($user->id);
        $anyOn = array_filter(self::ALL_PREFERENCES, static fn ($column) => !empty($prefs[$column]));
        if ($anyOn === []) {
            return 'all_off';
        }
        if (!$this->wantsInApp($prefs)) {
            return 'email_only';
        }
        $this->notifications->create($user->id, null, Notification::TYPE_TEST, 'This is a test notification. Notifications are working.');
        return 'sent';
    }

    /** @return list<Notification> */
    public function latest(int $userId, int $limit = 10): array
    {
        return $this->notifications->latestFor($userId, $limit);
    }

    public function unreadCount(int $userId): int
    {
        return $this->notifications->unreadCount($userId);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->notifications->markRead($id, $userId);
    }

    public function markAllRead(int $userId): void
    {
        $this->notifications->markAllRead($userId);
    }

    public function markReadForBug(int $userId, int $bugId): void
    {
        $this->notifications->markReadForBug($userId, $bugId);
    }

    /** @return list<int> Reporter and assignee, without duplicates. */
    private function watchers(Bug $bug): array
    {
        return array_values(array_unique(array_filter([$bug->reportedBy, $bug->assignedTo])));
    }

    /** @param array<string, mixed> $prefs */
    private function wantsInApp(array $prefs): bool
    {
        return in_array($prefs['notify_channel'] ?? 'in-app', ['in-app', 'both'], true);
    }
}
