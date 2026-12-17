<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\Bug;
use App\Models\Project;
use App\Models\User;

/**
 * Projects: list, details, create, edit, delete and team members (UR-3, FR-3.1 to FR-3.6).
 * Owner: Ali Ashraf Mahmoud.
 */
final class ProjectController extends Controller
{
    private const SORTS = ['updated', 'name', 'bugs', 'open'];

    public function index(): void
    {
        $user = $this->user();
        $status = in_array($this->request->query('status'), Project::STATUSES, true) ? $this->request->query('status') : 'All';
        $search = trim((string) $this->request->query('q', ''));
        $sort = in_array($this->request->query('sort'), self::SORTS, true) ? $this->request->query('sort') : 'updated';
        $mineOnly = $this->request->query('mine') === '1';

        $stats = $this->app->projects()->bugStats();
        $all = $this->app->projects()->all();
        $isMine = static fn (Project $p) => $p->managerId === $user->id || in_array($user->id, $p->memberIds, true);

        // Tab counts respect the "My projects" switch, like Phase I
        $scope = $mineOnly ? array_filter($all, $isMine) : $all;
        $counts = ['All' => count($scope)];
        foreach (Project::STATUSES as $s) {
            $counts[$s] = count(array_filter($scope, static fn (Project $p) => $p->status === $s));
        }

        $projects = array_filter($scope, static function (Project $p) use ($status, $search): bool {
            $matchesSearch = $search === '' || stripos($p->name . ' ' . $p->key . ' ' . $p->description, $search) !== false;
            return ($status === 'All' || $p->status === $status) && $matchesSearch;
        });
        $projects = $this->sortProjects(array_values($projects), $sort, $stats);

        $this->render('projects/index', [
            'title'     => 'Projects',
            'pageId'    => 'projects',
            'projects'  => $projects,
            'stats'     => $stats,
            'counts'    => $counts,
            'filters'   => ['status' => $status, 'q' => $search, 'sort' => $sort, 'mine' => $mineOnly],
            'usersById' => $this->usersById(),
            'canCreate' => $this->can('projects.create'),
        ]);
    }

    public function show(int $id): void
    {
        $project = $this->findProject($id);
        $stats = $this->app->projects()->bugStats()[$project->id] ?? ['total' => 0, 'open' => 0, 'done' => 0, 'critical_open' => 0];
        $byStatus = array_fill_keys(Bug::STATUSES, 0);
        foreach ($this->app->bugs()->search(['project_id' => $project->id], 'newest', 1, 1000)['items'] as $bug) {
            $byStatus[$bug->status]++;
        }

        $this->render('projects/show', [
            'title'      => $project->name,
            'pageId'     => 'projects',
            'project'    => $project,
            'stats'      => $stats,
            'byStatus'   => $byStatus,
            'usersById'  => $this->usersById(),
            'recentBugs' => $this->app->bugs()->recentForProject($project->id, 5), // FR-3.3
            'canEdit'    => $this->can('projects.edit', $project),
        ]);
    }

    public function create(): void
    {
        $this->renderForm(null);
    }

    public function store(): void
    {
        $user = $this->user();
        $input = $this->request->all();
        if (!$user->isAdmin()) {
            $input['manager_id'] = (string) $user->id; // FR-3.4: a PM creating a project becomes its manager
        }
        [$data, $members] = $this->validateProject($input, null, '/projects/create');

        $id = $this->app->projects()->create($data, $members);
        Flash::set('success', "Project {$data['name']} ({$data['project_key']}) created.");
        $this->redirect("/projects/$id");
    }

    public function edit(int $id): void
    {
        $project = $this->findProject($id);
        $this->authorize('projects.edit', $project); // PMs: only projects they manage (FR-3.5)
        $this->renderForm($project);
    }

    public function update(int $id): void
    {
        $project = $this->findProject($id);
        $this->authorize('projects.edit', $project);
        $input = $this->request->all();
        if (!$this->user()->isAdmin()) {
            $input['manager_id'] = (string) $project->managerId; // only admins reassign the manager
        }
        [$data, $members] = $this->validateProject($input, $project, "/projects/$id/edit");

        // FR-3.6: completing a project that still has open bugs needs an explicit confirmation
        $openBugs = $this->app->projects()->bugStats()[$project->id]['open'] ?? 0;
        if ($data['status'] === 'Completed' && $project->status !== 'Completed' && $openBugs > 0 && empty($input['confirm_complete'])) {
            $this->failValidation(
                ['status' => "This project still has $openBugs open " . ($openBugs === 1 ? 'bug' : 'bugs') . '. Tick the confirmation box to mark it Completed.'],
                $input, "/projects/$id/edit"
            );
        }

        $this->app->projects()->update($project->id, $data, $members);
        Flash::set('success', "{$data['name']} was updated.");
        $this->redirect("/projects/$id");
    }

    public function destroy(int $id): void
    {
        $project = $this->findProject($id);
        $this->authorize('projects.delete', $project);
        if ($this->app->projects()->countBugs($project->id) > 0) {
            Flash::set('error', "{$project->name} has bugs, so it can't be deleted. Mark it Completed instead.");
            $this->redirect("/projects/$id");
        }
        $this->app->projects()->delete($project->id);
        Flash::set('success', "Project {$project->name} was deleted.");
        $this->redirect('/projects');
    }

    /**
     * Table 8 (project form validation).
     * @return array{0: array<string, mixed>, 1: list<int>} [project data, member ids]
     */
    private function validateProject(array $input, ?Project $project, string $redirectTo): array
    {
        $input['project_key'] = strtoupper(trim((string) ($input['project_key'] ?? '')));
        $ignore = $project ? ',' . $project->id : '';
        $managerIds = array_map(static fn (User $u) => (string) $u->id, $this->managerCandidates($project));

        $data = $this->validate($input, [
            'name'        => "required|min:3|max:60|unique:projects,name$ignore",
            'project_key' => ['required', 'regex:/^[A-Z][A-Z0-9]{1,4}$/', "unique:projects,project_key$ignore"],
            'description' => 'required|min:10|max:300',
            'status'      => 'required|in:' . implode(',', Project::STATUSES),
            'manager_id'  => 'required|in:' . implode(',', $managerIds),
        ], $redirectTo, ['name' => 'Project name', 'project_key' => 'Key', 'manager_id' => 'Project manager'], [
            'project_key.regex'  => 'Use 2–5 upper-case letters or digits, starting with a letter.',
            'project_key.unique' => 'This key is already used by another project.',
            'manager_id.in'      => 'Choose an active project manager or administrator.',
        ]);

        // Team members: optional; only active developers/testers (or people already on the team)
        $allowed = array_map(static fn (User $u) => $u->id, $this->memberCandidates($project));
        $members = array_map('intval', (array) ($input['member_ids'] ?? []));
        if (array_diff($members, $allowed) !== []) {
            $this->failValidation(['member_ids' => 'Choose team members from the list.'], $input, $redirectTo);
        }
        $data['manager_id'] = (int) $data['manager_id'];
        return [$data, array_values(array_unique($members))];
    }

    private function renderForm(?Project $project): void
    {
        $this->render('projects/form', [
            'title'      => $project ? 'Edit ' . $project->name : 'New project',
            'pageId'     => 'projects',
            'project'    => $project,
            'managers'   => $this->managerCandidates($project),
            'candidates' => $this->memberCandidates($project),
            'openBugs'   => $project ? ($this->app->projects()->bugStats()[$project->id]['open'] ?? 0) : 0,
            'isAdmin'    => $this->user()->isAdmin(),
        ]);
    }

    /** @return list<User> Active PMs and admins, plus the current manager even if deactivated. */
    private function managerCandidates(?Project $project): array
    {
        $managers = $this->app->users()->listByRoles([User::ROLE_PM, User::ROLE_ADMIN]);
        if ($project !== null && !in_array($project->managerId, array_map(static fn ($u) => $u->id, $managers), true)) {
            $current = $this->app->users()->find($project->managerId);
            if ($current !== null) {
                $managers[] = $current;
            }
        }
        return $managers;
    }

    /** @return list<User> Active developers and testers, plus existing members even if inactive. */
    private function memberCandidates(?Project $project): array
    {
        $memberIds = $project?->memberIds ?? [];
        $all = $this->app->users()->listByRoles([User::ROLE_DEVELOPER, User::ROLE_TESTER], false);
        $candidates = array_filter($all, static fn (User $u) => $u->isActive() || in_array($u->id, $memberIds, true));
        usort($candidates, static fn (User $a, User $b) => [$a->role, $a->name] <=> [$b->role, $b->name]);
        return $candidates;
    }

    /** @return list<Project> */
    private function sortProjects(array $projects, string $sort, array $stats): array
    {
        $count = static fn (Project $p, string $key) => $stats[$p->id][$key] ?? 0;
        usort($projects, match ($sort) {
            'name'  => static fn ($a, $b) => strcasecmp($a->name, $b->name),
            'bugs'  => static fn ($a, $b) => $count($b, 'total') <=> $count($a, 'total'),
            'open'  => static fn ($a, $b) => $count($b, 'open') <=> $count($a, 'open'),
            default => static fn ($a, $b) => strcmp((string) $b->updatedAt, (string) $a->updatedAt),
        });
        return $projects;
    }

    /** @return array<int, User> */
    private function usersById(): array
    {
        $map = [];
        foreach ($this->app->users()->search([]) as $user) {
            $map[$user->id] = $user;
        }
        return $map;
    }

    private function findProject(int $id): Project
    {
        return $this->app->projects()->find($id) ?? throw new HttpException(404, 'This project does not exist.');
    }
}
