<?php

declare(strict_types=1);

namespace Tests\Unit\BugDetails;

use App\Models\Notification;
use App\Models\User;
use App\Services\BugService;
use App\Services\BugWorkflow;
use App\Services\BusinessRuleException;
use App\Services\NotificationService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeTransaction;
use Tests\Fakes\InMemoryBugHistoryRepository;
use Tests\Fakes\InMemoryBugRepository;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\Make;

/**
 * BugService: status changes and assignment write history and notifications
 * (FR-5.3, FR-5.6 to FR-5.8, FR-6.3 to FR-6.5, FR-10.4). Owner: Abdelrahman.
 */
final class BugStatusAndAssignmentTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryBugRepository $bugs;
    private InMemoryBugHistoryRepository $history;
    private InMemoryNotificationRepository $notifications;
    private BugService $service;
    private User $tester;
    private User $dev;

    protected function setUp(): void
    {
        $this->tester = Make::user(2, User::ROLE_TESTER);
        $this->dev = Make::user(3, User::ROLE_DEVELOPER);
        $this->users = (new InMemoryUserRepository())->add($this->tester, $this->dev, Make::user(4, User::ROLE_PM), Make::user(6, User::ROLE_DEVELOPER, 'Inactive'));
        $this->bugs = (new InMemoryBugRepository())->add(Make::bug(1, 'Open', 2, 3));
        $this->history = new InMemoryBugHistoryRepository();
        $this->notifications = new InMemoryNotificationRepository();
        $this->service = new BugService($this->bugs, $this->history, $this->users,
            new NotificationService($this->notifications, $this->users), new BugWorkflow(), new FakeTransaction());
    }

    public function testStatusChangeWritesHistoryAndNotifiesTheReporter(): void
    {
        $this->assertTrue($this->service->changeStatus($this->bugs->find(1), 'Open', 'In Progress', 'On it', $this->dev));

        $this->assertSame('In Progress', $this->bugs->find(1)->status);
        $this->assertSame(['status', 'Open', 'In Progress', 'On it'], array_values(array_intersect_key($this->history->entries[0], array_flip(['field', 'old', 'new', 'note']))));
        // reporter (2) is told, the developer who did it (3) is not
        $this->assertSame([2], $this->notifications->recipients(Notification::TYPE_STATUS_CHANGED));
    }

    public function testStaleExpectedStatusChangesNothing(): void
    {
        // the page showed "Resolved" but the bug is Open now (FR-6.4)
        $this->assertFalse($this->service->changeStatus($this->bugs->find(1), 'Resolved', 'Closed', '', $this->tester));
        $this->assertSame('Open', $this->bugs->find(1)->status);
        $this->assertSame([], $this->history->entries);
        $this->assertSame([], $this->notifications->created);
    }

    public function testInvalidTransitionIsRefused(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->service->changeStatus($this->bugs->find(1), 'Open', 'Closed', '', $this->dev);
    }

    public function testReopeningWithoutAReasonIsRefused(): void
    {
        $this->bugs->add(Make::bug(2, 'Resolved', 2, 3));
        $this->expectExceptionMessage('reason for reopening');
        $this->service->changeStatus($this->bugs->find(2), 'Resolved', 'Reopened', '   ', $this->tester);
    }

    public function testNotificationRespectsPreferences(): void
    {
        $this->users->savePreferences(2, ['notify_status_changed' => 0]);
        $this->service->changeStatus($this->bugs->find(1), 'Open', 'In Progress', null, $this->dev);
        $this->assertSame([], $this->notifications->created, 'reporter turned status notifications off');
        $this->assertCount(1, $this->history->entries, 'history is written anyway');
    }

    public function testAssignmentRecordsHistoryAndNotifiesTheNewAssignee(): void
    {
        $this->users->add(Make::user(5, User::ROLE_DEVELOPER));
        $saved = $this->service->assign($this->bugs->find(1), 5, '2026-12-31', 'Knows this module', Make::user(4, User::ROLE_PM));

        $this->assertTrue($saved);
        $this->assertSame(5, $this->bugs->find(1)->assignedTo);
        $this->assertSame(['assigned_to', 'deadline'], array_column($this->history->entries, 'field'));
        $this->assertSame(['User 3', 'User 5', 'Knows this module'], [$this->history->entries[0]['old'], $this->history->entries[0]['new'], $this->history->entries[0]['note']]);
        $this->assertSame([5], $this->notifications->recipients(Notification::TYPE_BUG_ASSIGNED));
    }

    public function testNothingChangedSavesNothing(): void
    {
        $this->assertFalse($this->service->assign($this->bugs->find(1), 3, null, null, $this->tester));
        $this->assertSame([], $this->history->entries);
    }

    public function testOnlyActiveDevelopersCanBeAssigned(): void
    {
        foreach ([4 => 'project manager', 6 => 'inactive developer'] as $id => $who) {
            try {
                $this->service->assign($this->bugs->find(1), $id, null, null, $this->tester);
                $this->fail("Assigning a $who should fail");
            } catch (BusinessRuleException) {
                $this->assertSame(3, $this->bugs->find(1)->assignedTo);
            }
        }
    }

    public function testUnassigningStoresNullNotText(): void
    {
        $this->service->assign($this->bugs->find(1), null, null, null, $this->tester);
        $this->assertSame(['User 3', null], [$this->history->entries[0]['old'], $this->history->entries[0]['new']]);
    }
}
