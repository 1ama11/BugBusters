<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\Bug;

/**
 * Bug list, reporting, editing and deleting (Youssef El Moataz Bellah Islam):
 * UR-4.1, UR-8, FR-4.1, FR-4.2, FR-8.1 to FR-8.7.
 * The bug details page, status changes and assignment are in BugDetailsController.
 */
final class BugController extends Controller
{
    private const PER_PAGE = 10;
    private const SORTS = ['newest', 'oldest', 'priority', 'severity'];

    /* ===================== List (FR-8.1 to FR-8.7) ===================== */

    public function index(): void
    {
        $filters = $this->listFilters();
        $sort = in_array($this->request->query('sort'), self::SORTS, true) ? $this->request->query('sort') : 'newest';
        $page = $this->queryInt('page', 1);
        $result = $this->app->bugs()->search($filters, $sort, $page, self::PER_PAGE);

        $this->render('bugs/index', [
            'title'     => 'All Bugs',
            'pageId'    => 'bugs',
            'bugs'      => $result['items'],
            'total'     => $result['total'],
            'page'      => $page,
            'perPage'   => self::PER_PAGE,
            'filters'   => $filters,
            'sort'      => $sort,
            'projects'  => $this->app->projects()->all(),
            'canReport' => $this->can('bugs.report'),
        ]);
    }

    /** Read and whitelist the list filters from the query string (invalid values are ignored). */
    private function listFilters(): array
    {
        $pick = fn (string $key, array $allowed) => in_array($this->request->query($key), $allowed, true) ? $this->request->query($key) : '';
        $projectId = $this->queryInt('project_id');
        return [
            'q'          => mb_substr(trim((string) $this->request->query('q', '')), 0, 100),
            'status'     => $pick('status', Bug::STATUSES),
            'severity'   => $pick('severity', Bug::SEVERITIES),
            'priority'   => $pick('priority', Bug::PRIORITIES),
            'project_id' => $projectId > 0 ? $projectId : '',
        ];
    }

    /* ===================== Report (FR-4.1, FR-4.2) ===================== */

    public function create(): void
    {
        $settings = $this->app->settings()->all();
        $this->render('bugs/form', [
            'title'    => 'Report Bug',
            'pageId'   => 'report-bug',
            'bug'      => null,
            'projects' => $this->app->projects()->all(),
            'defaults' => [
                'severity'   => $settings['default_bug_severity'],
                'priority'   => $settings['default_bug_priority'],
                'project_id' => (string) $this->queryInt('project_id', 0),
            ],
        ]);
    }

    public function store(): void
    {
        $data = $this->validateBug('/bugs/create');
        $id = $this->app->bugService()->report($data, $this->user());
        Flash::set('success', display_id('BUG', $id) . ' was reported. You can now attach screenshots or files.');
        $this->redirect("/bugs/$id");
    }

    /* ===================== Edit / delete ===================== */

    public function edit(int $id): void
    {
        $bug = $this->findBug($id);
        $this->authorize('bugs.update', $bug);
        $this->render('bugs/form', [
            'title'    => 'Edit ' . $bug->displayId(),
            'pageId'   => 'bugs',
            'bug'      => $bug,
            'projects' => $this->app->projects()->all(),
            'defaults' => [],
        ]);
    }

    public function update(int $id): void
    {
        $bug = $this->findBug($id);
        $this->authorize('bugs.update', $bug);
        $data = $this->validateBug("/bugs/$id/edit");
        $this->app->bugService()->update($bug, $data, $this->user());
        Flash::set('success', $bug->displayId() . ' was updated.');
        $this->redirect("/bugs/$id");
    }

    public function destroy(int $id): void
    {
        $bug = $this->findBug($id); // the route already requires 'bugs.delete' (Admin, PM)
        $this->app->attachmentService()->deleteBugWithFiles($bug, $this->app->bugService()->delete(...));
        Flash::set('success', $bug->displayId() . ' and its comments, history and attachments were deleted.');
        $this->redirect('/bugs');
    }

    /** Table 9 (Report Bug form validation). */
    private function validateBug(string $redirectTo): array
    {
        $data = $this->validate($this->request->all(), [
            'title'       => 'required|max:150',
            'description' => 'required|max:5000',
            'severity'    => 'required|in:' . implode(',', Bug::SEVERITIES),
            'priority'    => 'required|in:' . implode(',', Bug::PRIORITIES),
            'project_id'  => 'required|int|exists:projects,id',
        ], $redirectTo, ['title' => 'Bug title'], ['project_id.required' => 'Please select a project.']);
        $data['project_id'] = (int) $data['project_id'];
        return $data;
    }

    /* ===================== Helpers ===================== */

    private function findBug(int $id): Bug
    {
        return $this->app->bugs()->find($id) ?? throw new HttpException(404, 'This bug does not exist.');
    }
}
