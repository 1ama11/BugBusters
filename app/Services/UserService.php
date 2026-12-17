<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

/**
 * Administrator actions on accounts, with the guard rails from the SRS:
 *   FR-2.10 an admin cannot change their own role or status
 *   FR-2.11 the last active admin cannot be demoted or deactivated
 *   Users with activity are deactivated, never deleted (keeps history, NFR-25).
 * Owner: Ali Ashraf Mahmoud.
 */
final class UserService
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /** @param array{name: string, job_title: ?string, role: string, status: string} $data */
    public function update(User $actor, User $target, array $data): void
    {
        $this->guardRoleAndStatus($actor, $target, $data['role'], $data['status']);
        $this->users->update($target->id, [
            'name'      => $data['name'],
            'job_title' => $data['job_title'] !== '' ? $data['job_title'] : null,
            'role'      => $data['role'],
            'status'    => $data['status'],
        ]);
    }

    /** Activate an inactive user or deactivate an active one. Returns the new status. */
    public function toggleStatus(User $actor, User $target): string
    {
        $newStatus = $target->isActive() ? 'Inactive' : 'Active';
        $this->guardRoleAndStatus($actor, $target, $target->role, $newStatus);
        $this->users->update($target->id, ['status' => $newStatus]);
        return $newStatus;
    }

    public function delete(User $actor, User $target): void
    {
        if ($actor->id === $target->id) {
            throw new BusinessRuleException("You can't delete your own account.");
        }
        if ($this->users->hasActivity($target->id)) {
            throw new BusinessRuleException("{$target->name} has bugs, comments or projects. Deactivate the account instead, so the history is kept.");
        }
        if ($this->isLastActiveAdmin($target)) {
            throw new BusinessRuleException('The workspace needs at least one active administrator.');
        }
        $this->users->delete($target->id);
    }

    private function guardRoleAndStatus(User $actor, User $target, string $newRole, string $newStatus): void
    {
        $changesAccess = $newRole !== $target->role || $newStatus !== $target->status;
        if ($actor->id === $target->id && $changesAccess) {
            throw new BusinessRuleException("You can't change your own role or account status. Ask another administrator.");
        }
        $losesAdmin = $newRole !== User::ROLE_ADMIN || $newStatus !== 'Active';
        if ($losesAdmin && $this->isLastActiveAdmin($target)) {
            throw new BusinessRuleException('The workspace needs at least one active administrator.');
        }
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->isAdmin() && $user->isActive() && $this->users->countActiveAdmins() <= 1;
    }
}
