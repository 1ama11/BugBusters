<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\User;
use App\Services\BusinessRuleException;

/**
 * User management, administrators only (UR-2.3 to UR-2.5, FR-2.6 to FR-2.13).
 * The 'can:users.manage' middleware already blocks other roles for every route here.
 * Owner: Ali Ashraf Mahmoud.
 */
final class UserController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q'      => trim((string) $this->request->query('q', '')),
            'role'   => in_array($this->request->query('role'), User::ROLES, true) ? $this->request->query('role') : '',
            'status' => in_array($this->request->query('status'), User::STATUSES, true) ? $this->request->query('status') : '',
        ];
        $sort = (string) $this->request->query('sort', 'name');
        $direction = $this->request->query('dir') === 'desc' ? 'desc' : 'asc';

        $this->render('users/index', [
            'title'     => 'User Management',
            'pageId'    => 'users',
            'users'     => $this->app->users()->search($filters, $sort, $direction),
            'stats'     => $this->app->users()->stats(),
            'filters'   => $filters,
            'sort'      => $sort,
            'direction' => $direction,
        ]);
    }

    public function show(int $id): void
    {
        $user = $this->findUser($id);
        $bugs = $this->app->bugs();
        $projects = array_filter(
            $this->app->projects()->all(),
            static fn ($p) => $p->managerId === $user->id || in_array($user->id, $p->memberIds, true)
        );

        $this->render('users/show', [
            'title'        => 'User details',
            'pageId'       => 'users',
            'user'         => $user,
            'reported'     => $bugs->search(['reported_by' => $user->id], 'newest', 1, 1)['total'],
            'assigned'     => $bugs->search(['assigned_to' => $user->id], 'newest', 1, 1)['total'],
            'openAssigned' => $bugs->search(['assigned_to' => $user->id, 'open_only' => true], 'newest', 1, 1)['total'],
            'projects'     => $projects,
        ]);
    }

    public function edit(int $id): void
    {
        $user = $this->findUser($id);
        $this->render('users/edit', [
            'title'  => 'Edit user',
            'pageId' => 'users',
            'user'   => $user,
            'isSelf' => $user->id === $this->user()->id,
        ]);
    }

    public function update(int $id): void
    {
        $target = $this->findUser($id);
        $input = $this->request->all();
        if ($target->id === $this->user()->id) {
            // FR-2.10: the form disables these fields for yourself; keep the current values
            $input['role'] = $target->role;
            $input['status'] = $target->status;
        }
        // FR-2.9: name 3-60, job title up to 60, valid role and status. Email is read-only (not accepted).
        $data = $this->validate($input, [
            'name'      => 'required|min:3|max:60',
            'job_title' => 'nullable|max:60',
            'role'      => 'required|in:' . implode(',', User::ROLES),
            'status'    => 'required|in:' . implode(',', User::STATUSES),
        ], "/users/$id/edit", ['name' => 'Full name']);

        try {
            $this->app->userService()->update($this->user(), $target, $data + ['job_title' => '']);
        } catch (BusinessRuleException $e) {
            $this->failValidation(['role' => $e->getMessage()], $input, "/users/$id/edit", $e->getMessage());
        }
        Flash::set('success', "{$data['name']} was updated.");
        $this->redirect('/users');
    }

    public function toggleStatus(int $id): void
    {
        $target = $this->findUser($id);
        try {
            $status = $this->app->userService()->toggleStatus($this->user(), $target);
            Flash::set('success', "{$target->name} has been " . ($status === 'Active' ? 'activated.' : 'deactivated.'));
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
        }
        $this->redirect('/users');
    }

    public function destroy(int $id): void
    {
        $target = $this->findUser($id);
        try {
            $this->app->userService()->delete($this->user(), $target);
            Flash::set('success', "{$target->name} was deleted.");
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
        }
        $this->redirect('/users');
    }

    private function findUser(int $id): User
    {
        return $this->app->users()->find($id) ?? throw new HttpException(404, 'This user does not exist.');
    }
}
