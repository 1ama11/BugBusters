<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\Bug;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\BugWorkflow;
use App\Services\BusinessRuleException;

/**
 * Bug details page, status workflow and assignment (Abdelrahman Omar Mohamed):
 * UR-4 to UR-7, FR-5.1 to FR-5.8, FR-6.1 to FR-6.7.
 */
final class BugDetailsController extends Controller
{
    /* ===================== Details (UR-4 to UR-7) ===================== */

    public function show(int $id): void
    {
        $bug = $this->findBug($id);
        $user = $this->user();
        $this->app->notifications()->markReadForBug($user->id, $bug->id);
        $history = $this->app->history()->forBug($bug->id);
        $canUpdate = $this->can('bugs.update', $bug);

        $this->render('bugs/show', [
            'title'        => 'Bug Details',
            'pageId'       => 'bugs',
            'bug'          => $bug,
            'project'      => $this->app->projects()->find($bug->projectId),
            'comments'     => $this->app->comments()->forBug($bug->id),
            'history'      => $history,
            'attachments'  => $this->app->attachments()->forBug($bug->id),
            'reachedAt'    => $this->lastReachedDates($history),
            'finishedAt'   => $this->lastFinishedAt($history),
            'canUpdate'    => $canUpdate,
            'transitions'  => $canUpdate ? $this->app->workflow()->allowedTransitions($bug->status, $user->role) : [],
            'canAssign'    => $this->can('bugs.assign'),
            'canAttach'    => $this->can('attachments.upload', $bug),
            'canDelete'    => $this->can('bugs.delete'),
            'developers'   => $this->developerOptions($bug),
            'maxUploadMb'  => (int) $this->app->settings()->all()['max_attachment_mb'],
            'acceptTypes'  => '.' . implode(',.', array_keys(AttachmentService::ALLOWED)),
            'noteRequired' => BugWorkflow::NOTE_REQUIRED,
        ]);
    }

    /* ===================== Status (FR-6.1 to FR-6.5) ===================== */

    public function changeStatus(int $id): void
    {
        $bug = $this->findBug($id);
        $this->authorize('bugs.update', $bug); // Developer: assigned only; Tester: reported or assigned
        $newStatus = (string) $this->request->input('status', '');
        $expected = (string) $this->request->input('expected_status', '');
        if (!in_array($newStatus, Bug::STATUSES, true)) {
            throw new HttpException(403, 'Unknown status.');
        }

        try {
            $changed = $this->app->bugService()->changeStatus($bug, $expected, $newStatus, (string) $this->request->input('note', ''), $this->user());
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            $this->redirect("/bugs/$id");
        }
        if (!$changed) {
            // FR-6.4: someone else changed the status while the dialog was open
            Flash::set('warning', 'Someone else changed the status of this bug in the meantime. The page was refreshed; please check and try again.');
            $this->redirect("/bugs/$id");
        }
        Flash::set('success', "{$bug->displayId()} moved to $newStatus.");
        $this->redirect("/bugs/$id");
    }

    /* ===================== Assignment (FR-5.1 to FR-5.8) ===================== */

    public function assign(int $id): void
    {
        $bug = $this->findBug($id); // the route already requires 'bugs.assign' (Admin, PM, Tester)
        $developerIds = array_map(static fn (User $u) => (string) $u->id, $this->developerOptions($bug));
        $data = $this->validate($this->request->all(), [
            'assigned_to' => 'nullable|in:' . implode(',', $developerIds),  // FR-5.3
            'deadline'    => $this->request->input('deadline') === $bug->deadline ? 'nullable|date' : 'nullable|date|not_past', // FR-5.4
            'note'        => 'nullable|max:200',                             // FR-5.5
        ], "/bugs/$id", ['assigned_to' => 'Developer'], ['assigned_to.in' => 'Choose an active developer.']);

        try {
            $assignee = $data['assigned_to'] !== null ? (int) $data['assigned_to'] : null;
            $saved = $this->app->bugService()->assign($bug, $assignee, $data['deadline'], $data['note'], $this->user());
        } catch (BusinessRuleException $e) {
            $this->failValidation(['assigned_to' => $e->getMessage()], $this->request->all(), "/bugs/$id", $e->getMessage());
        }
        if (!$saved) {
            Flash::set('info', 'Nothing changed, so there was nothing to save.'); // FR-5.6
        } else {
            Flash::set('success', "Assignment of {$bug->displayId()} was saved.");
        }
        $this->redirect("/bugs/$id");
    }

    /* ===================== Helpers ===================== */

    /** @return list<User> Active developers, plus the current assignee even if deactivated. */
    private function developerOptions(Bug $bug): array
    {
        $developers = $this->app->users()->listByRoles([User::ROLE_DEVELOPER]);
        if ($bug->assignedTo !== null && !in_array($bug->assignedTo, array_map(static fn ($u) => $u->id, $developers), true)) {
            $current = $this->app->users()->find($bug->assignedTo);
            if ($current !== null) {
                $developers[] = $current;
            }
        }
        return $developers;
    }

    /** @return array<string, string> status => when the bug last reached it (for the progress tracker, FR-6.6) */
    private function lastReachedDates(array $history): array
    {
        $dates = [];
        foreach ($history as $entry) {
            if (in_array($entry->field, ['created', 'status'], true) && $entry->newValue !== null) {
                $dates[$entry->newValue] = $entry->createdAt;
            }
        }
        return $dates;
    }

    private function lastFinishedAt(array $history): ?string
    {
        $finished = null;
        foreach ($history as $entry) {
            if ($entry->field === 'status' && in_array($entry->newValue, ['Resolved', 'Closed'], true)) {
                $finished = $entry->createdAt;
            }
        }
        return $finished;
    }

    private function findBug(int $id): Bug
    {
        return $this->app->bugs()->find($id) ?? throw new HttpException(404, 'This bug does not exist.');
    }
}
