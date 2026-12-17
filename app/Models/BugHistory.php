<?php

declare(strict_types=1);

namespace App\Models;

/** One entry of a bug's audit trail (status, assignment, priority, severity, deadline). */
final class BugHistory
{
    public const FIELDS = ['created', 'status', 'assigned_to', 'priority', 'severity', 'deadline'];

    public function __construct(
        public readonly int $id,
        public readonly int $bugId,
        public readonly int $changedBy,
        public readonly string $field,
        public readonly ?string $oldValue,
        public readonly ?string $newValue,
        public readonly ?string $note,
        public readonly ?string $createdAt = null,
        public readonly ?string $changedByName = null,
        public readonly ?string $bugTitle = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['bug_id'],
            (int) $row['changed_by'],
            (string) $row['field'],
            $row['old_value'] ?? null,
            $row['new_value'] ?? null,
            $row['note'] ?? null,
            $row['created_at'] ?? null,
            $row['changed_by_name'] ?? null,
            $row['bug_title'] ?? null,
        );
    }

    /** Short sentence for timelines and the activity feed. */
    public function summary(): string
    {
        return match ($this->field) {
            'created'     => 'reported the bug',
            'status'      => "changed status from {$this->oldValue} to {$this->newValue}",
            'assigned_to' => $this->newValue === null
                ? "unassigned {$this->oldValue}"
                : "assigned the bug to {$this->newValue}" . ($this->oldValue ? " (was {$this->oldValue})" : ''),
            'deadline'    => 'changed the deadline from ' . ($this->oldValue ?? 'none') . ' to ' . ($this->newValue ?? 'none'),
            default       => "changed {$this->field} from {$this->oldValue} to {$this->newValue}",
        };
    }
}
