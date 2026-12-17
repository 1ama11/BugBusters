<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Transaction;
use App\Models\Bug;
use App\Models\User;
use App\Repositories\Contracts\BugHistoryRepositoryInterface;
use App\Repositories\Contracts\BugRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;

/**
 * All changes to bugs go through here, so the history entries (FR-4.1, FR-5.7, FR-6.5)
 * and notifications (FR-5.8) can never be forgotten by a controller.
 * Each change runs in one transaction: the bug and its history are saved together (NFR-13).
 */
final class BugService
{
    /** Fields whose changes are written to bug_history when a bug is edited. */
    private const TRACKED_FIELDS = ['priority', 'severity'];

    public function __construct(
        private readonly BugRepositoryInterface $bugs,
        private readonly BugHistoryRepositoryInterface $history,
        private readonly UserRepositoryInterface $users,
        private readonly NotificationService $notifier,
        private readonly BugWorkflow $workflow,
        private readonly Transaction $transaction,
    ) {
    }

    /**
     * FR-4.1: new bug gets status Open, the current user as reporter and a "Bug reported" history entry.
     * @param array{project_id: int, title: string, description: string, severity: string, priority: string} $data
     */
    public function report(array $data, User $reporter): int
    {
        return $this->transaction->run(function () use ($data, $reporter): int {
            $id = $this->bugs->create($data + ['reported_by' => $reporter->id]);
            $this->history->add($id, $reporter->id, 'created', null, 'Open', 'Bug reported');
            return $id;
        });
    }

    /**
     * Edit the bug's details. Priority and severity changes are recorded in the history.
     * @param array{title: string, description: string, severity: string, priority: string, project_id: int} $changes
     */
    public function update(Bug $bug, array $changes, User $actor): void
    {
        $this->transaction->run(function () use ($bug, $changes, $actor): void {
            $this->bugs->update($bug->id, $changes);
            foreach (self::TRACKED_FIELDS as $field) {
                if (isset($changes[$field]) && $changes[$field] !== $bug->$field) {
                    $this->history->add($bug->id, $actor->id, $field, $bug->$field, $changes[$field]);
                }
            }
        });
    }

    /**
     * Assign / reassign / unassign and set the deadline (FR-5.1 to FR-5.8).
     * Returns false when nothing changed (FR-5.6: "nothing to save").
     */
    public function assign(Bug $bug, ?int $assigneeId, ?string $deadline, ?string $note, User $actor): bool
    {
        $assigneeChanged = $assigneeId !== $bug->assignedTo;
        $deadlineChanged = $deadline !== $bug->deadline;
        if (!$assigneeChanged && !$deadlineChanged) {
            return false;
        }
        if ($assigneeId !== null) {
            $assignee = $this->users->find($assigneeId);
            // FR-5.3: only active developers can be assigned
            if ($assignee === null || !$assignee->isActive() || $assignee->role !== User::ROLE_DEVELOPER) {
                throw new BusinessRuleException('Bugs can only be assigned to active developers.');
            }
        }

        $this->transaction->run(function () use ($bug, $assigneeId, $deadline, $note, $actor, $assigneeChanged, $deadlineChanged): void {
            $this->bugs->update($bug->id, ['assigned_to' => $assigneeId, 'deadline' => $deadline]);
            if ($assigneeChanged) {
                $this->history->add($bug->id, $actor->id, 'assigned_to',
                    $this->userName($bug->assignedTo), $this->userName($assigneeId), $note);
            }
            if ($deadlineChanged) {
                $this->history->add($bug->id, $actor->id, 'deadline', $bug->deadline, $deadline, $assigneeChanged ? null : $note);
            }
            if ($assigneeChanged && $assigneeId !== null) {
                $this->notifier->bugAssigned($bug, $assigneeId, $actor);
            }
        });
        return true;
    }

    /**
     * Move the bug through the workflow (FR-6.1 to FR-6.5).
     * $expectedStatus is the status the user saw; if it changed meanwhile, nothing is saved and false is returned (FR-6.4).
     *
     * @throws BusinessRuleException for a transition that is not allowed or a missing reason
     */
    public function changeStatus(Bug $bug, string $expectedStatus, string $newStatus, ?string $note, User $actor): bool
    {
        if ($expectedStatus !== $bug->status) {
            return false;
        }
        if (!$this->workflow->canTransition($bug->status, $newStatus, $actor->role)) {
            throw new BusinessRuleException("A bug cannot move from {$bug->status} to {$newStatus}.");
        }
        $note = trim((string) $note);
        if ($this->workflow->requiresNote($newStatus) && $note === '') {
            throw new BusinessRuleException('Please give a reason for reopening the bug.');
        }
        if (mb_strlen($note) > BugWorkflow::NOTE_MAX_LENGTH) {
            throw new BusinessRuleException('The note must be ' . BugWorkflow::NOTE_MAX_LENGTH . ' characters or fewer.');
        }

        return $this->transaction->run(function () use ($bug, $newStatus, $note, $actor): bool {
            if (!$this->bugs->updateStatus($bug->id, $bug->status, $newStatus)) {
                return false; // someone else changed it first
            }
            $this->history->add($bug->id, $actor->id, 'status', $bug->status, $newStatus, $note);
            $this->notifier->statusChanged($bug, $newStatus, $actor);
            return true;
        });
    }

    public function delete(Bug $bug): void
    {
        $this->bugs->delete($bug->id);
    }

    /** Name snapshot for the history (null = nobody assigned). */
    private function userName(?int $userId): ?string
    {
        if ($userId === null) {
            return null;
        }
        return $this->users->find($userId)?->name ?? 'Unknown user';
    }
}
