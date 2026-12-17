<?php

declare(strict_types=1);

namespace Tests\Unit\Bugs;

use App\Core\Validator;
use App\Models\Bug;
use App\Models\User;
use App\Services\BugService;
use App\Services\BugWorkflow;
use App\Services\NotificationService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeTransaction;
use Tests\Fakes\InMemoryBugHistoryRepository;
use Tests\Fakes\InMemoryBugRepository;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\Make;

/** Reporting and editing bugs (UR-4.1, FR-4.1, Table 9). Owner: Youssef. */
final class BugReportingTest extends TestCase
{
    private InMemoryBugRepository $bugs;
    private InMemoryBugHistoryRepository $history;
    private FakeTransaction $transaction;
    private BugService $service;

    protected function setUp(): void
    {
        $users = (new InMemoryUserRepository())->add(Make::user(2, User::ROLE_TESTER));
        $this->bugs = new InMemoryBugRepository();
        $this->history = new InMemoryBugHistoryRepository();
        $this->transaction = new FakeTransaction();
        $this->service = new BugService($this->bugs, $this->history, $users,
            new NotificationService(new InMemoryNotificationRepository(), $users), new BugWorkflow(), $this->transaction);
    }

    /** Same rules as BugController::validateBug() without the database "exists" rule. */
    private function table9(array $data): array
    {
        $v = new Validator($data, [
            'title'       => 'required|max:150',
            'description' => 'required|max:5000',
            'severity'    => 'required|in:' . implode(',', Bug::SEVERITIES),
            'priority'    => 'required|in:' . implode(',', Bug::PRIORITIES),
            'project_id'  => 'required|int',
        ]);
        $v->passes();
        return $v->errors();
    }

    public function testReportFormRequiresEveryField(): void
    {
        $errors = $this->table9(['title' => ' ', 'description' => '', 'severity' => '', 'priority' => '', 'project_id' => '']);
        $this->assertSame(['title', 'description', 'severity', 'priority', 'project_id'], array_keys($errors));
    }

    public function testReportFormRejectsUnknownSeverity(): void
    {
        $errors = $this->table9(['title' => 'Crash', 'description' => 'd', 'severity' => 'Blocker', 'priority' => 'High', 'project_id' => '1']);
        $this->assertSame(['severity'], array_keys($errors));
    }

    public function testNewBugIsOpenWithReporterAndCreatedHistory(): void
    {
        $id = $this->service->report(['project_id' => 1, 'title' => 'Crash on save', 'description' => 'd', 'severity' => 'High', 'priority' => 'Low'], Make::user(2, User::ROLE_TESTER));

        $bug = $this->bugs->find($id);
        $this->assertSame('Open', $bug->status);
        $this->assertSame(2, $bug->reportedBy);
        $this->assertSame('BUG-001', $bug->displayId());
        $this->assertSame([['bug_id' => $id, 'by' => 2, 'field' => 'created', 'old' => null, 'new' => 'Open', 'note' => 'Bug reported']], $this->history->entries);
        $this->assertSame(1, $this->transaction->runs, 'bug + history are saved in one transaction');
    }

    public function testEditRecordsOnlyChangedPriorityAndSeverity(): void
    {
        $bug = Make::bug(1, 'Open', 2, null, ['priority' => 'Medium', 'severity' => 'High']);
        $this->bugs->add($bug);
        $this->service->update($bug, ['title' => 'New title', 'description' => 'd', 'severity' => 'High', 'priority' => 'Critical', 'project_id' => 1], Make::user(1, User::ROLE_ADMIN));

        $this->assertSame('New title', $this->bugs->find(1)->title);
        $this->assertCount(1, $this->history->entries);
        $this->assertSame(['priority', 'Medium', 'Critical'], [$this->history->entries[0]['field'], $this->history->entries[0]['old'], $this->history->entries[0]['new']]);
    }
}
