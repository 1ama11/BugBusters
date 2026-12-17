<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * Bug life cycle rules from SRS Table 10 (FR-6.1 to FR-6.3).
 * A table-driven policy: the allowed moves are data, so changing the workflow
 * means editing TRANSITIONS, not if/else code.
 */
final class BugWorkflow
{
    /** current status => statuses it may move to */
    public const TRANSITIONS = [
        'Open'        => ['In Progress', 'Resolved', 'Closed'],
        'In Progress' => ['Resolved', 'Open'],
        'Resolved'    => ['Closed', 'Reopened'],
        'Closed'      => ['Reopened'],
        'Reopened'    => ['In Progress', 'Resolved'],
    ];

    /** Moving to these statuses needs a reason (FR-6.3). */
    public const NOTE_REQUIRED = ['Reopened'];

    public const NOTE_MAX_LENGTH = 300;

    /** @return list<string> The statuses this role may move a bug to from $current. */
    public function allowedTransitions(string $current, string $role): array
    {
        $next = self::TRANSITIONS[$current] ?? [];
        if ($role === User::ROLE_DEVELOPER) {
            // FR-6.1: closing is left to testers, project managers and administrators
            $next = array_values(array_diff($next, ['Closed']));
        }
        return $next;
    }

    public function canTransition(string $from, string $to, string $role): bool
    {
        return in_array($to, $this->allowedTransitions($from, $role), true);
    }

    public function requiresNote(string $to): bool
    {
        return in_array($to, self::NOTE_REQUIRED, true);
    }
}
