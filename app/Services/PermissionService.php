<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use App\Models\Bug;
use App\Models\Comment;
use App\Models\Project;
use App\Models\User;

/**
 * The ONE place that decides who may do what (SRS Table 6, NFR-8, NFR-17).
 * Controllers, middleware and views all ask can(); nothing else checks roles.
 *
 *   $permissions->can($user, 'bugs.update', $bug);
 */
final class PermissionService
{
    private const ALL = User::ROLES;
    private const ADMIN = [User::ROLE_ADMIN];
    private const ADMIN_PM = [User::ROLE_ADMIN, User::ROLE_PM];
    private const REPORTERS = [User::ROLE_ADMIN, User::ROLE_PM, User::ROLE_TESTER];

    /** Role-level table. Some actions add a rule about the specific record (see subjectAllows). */
    private const TABLE = [
        'users.manage'       => self::ADMIN,
        'settings.system'    => self::ADMIN,
        'projects.view'      => self::ALL,
        'projects.create'    => self::ADMIN_PM,
        'projects.edit'      => self::ADMIN_PM,   // PM: only projects they manage
        'projects.delete'    => self::ADMIN_PM,   // same rule as edit
        'bugs.view'          => self::ALL,
        'bugs.report'        => self::REPORTERS,
        'bugs.assign'        => self::REPORTERS,
        'bugs.update'        => self::ALL,        // Developer: assigned; Tester: reported or assigned
        'bugs.delete'        => self::ADMIN_PM,
        'comments.create'    => self::ALL,
        'comments.manage'    => self::ALL,        // edit/delete: own comment, Admin any
        'attachments.upload' => self::ALL,        // reporter roles, or anyone who can update the bug
        'attachments.delete' => self::ALL,        // uploader, or anyone who can update the bug
        'reports.view'       => self::ALL,
    ];

    public function can(User $user, string $action, ?object $subject = null): bool
    {
        if (!$user->isActive() || !in_array($user->role, self::TABLE[$action] ?? [], true)) {
            return false; // unknown actions are denied by default
        }
        return $subject === null || $this->subjectAllows($user, $action, $subject);
    }

    /** Record-level rules (prevents IDOR: knowing an id is not enough). */
    private function subjectAllows(User $user, string $action, object $subject): bool
    {
        return match (true) {
            $subject instanceof Project && in_array($action, ['projects.edit', 'projects.delete'], true)
                => $user->isAdmin() || $subject->managerId === $user->id,
            $subject instanceof Bug && $action === 'bugs.update'
                => $this->canUpdateBug($user, $subject),
            $subject instanceof Bug && $action === 'attachments.upload'
                => in_array($user->role, self::REPORTERS, true) || $this->canUpdateBug($user, $subject),
            $subject instanceof Comment && $action === 'comments.manage'
                => $user->isAdmin() || $subject->userId === $user->id,
            $subject instanceof Attachment && $action === 'attachments.delete'
                => $user->isAdmin() || $subject->uploadedBy === $user->id,
            default => true,
        };
    }

    private function canUpdateBug(User $user, Bug $bug): bool
    {
        return match ($user->role) {
            User::ROLE_ADMIN, User::ROLE_PM => true,
            User::ROLE_DEVELOPER => $bug->assignedTo === $user->id,
            User::ROLE_TESTER => $bug->reportedBy === $user->id || $bug->assignedTo === $user->id,
            default => false,
        };
    }
}
