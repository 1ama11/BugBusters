<?php

declare(strict_types=1);

namespace Tests\Unit\BugDetails;

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\Make;

/** In-app notifications and the test button (FR-7.6, FR-10.4, FR-10.5). Owner: Abdelrahman. */
final class NotificationServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryNotificationRepository $repo;
    private NotificationService $service;

    protected function setUp(): void
    {
        $this->users = (new InMemoryUserRepository())->add(Make::user(2, User::ROLE_TESTER), Make::user(3));
        $this->repo = new InMemoryNotificationRepository();
        $this->service = new NotificationService($this->repo, $this->users);
    }

    public function testCommentNotifiesReporterAndAssigneeButNotTheAuthor(): void
    {
        $this->service->commentAdded(Make::bug(1, 'Open', 2, 3), Make::user(3));
        $this->assertSame([2], $this->repo->recipients(Notification::TYPE_NEW_COMMENT));
    }

    public function testEmailOnlyChannelCreatesNoInAppNotification(): void
    {
        $this->users->savePreferences(2, ['notify_channel' => 'email']);
        $this->assertFalse($this->service->notify(2, 1, Notification::TYPE_NEW_COMMENT, 'x', 3));
        $this->assertSame([], $this->repo->created);
    }

    public function testSendTestReportsTheReason(): void
    {
        $this->assertSame('sent', $this->service->sendTest(Make::user(3)));
        $this->assertSame(1, $this->repo->unreadCount(3));

        $this->users->savePreferences(2, ['notify_bug_assigned' => 0, 'notify_status_changed' => 0, 'notify_new_comment' => 0]);
        $this->assertSame('all_off', $this->service->sendTest(Make::user(2)));

        $this->users->savePreferences(2, ['notify_new_comment' => 1, 'notify_channel' => 'email']);
        $this->assertSame('email_only', $this->service->sendTest(Make::user(2)));
    }
}
