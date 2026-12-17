<?php

declare(strict_types=1);

namespace App\Models;

final class Bug
{
    public const STATUSES = ['Open', 'In Progress', 'Resolved', 'Closed', 'Reopened'];
    public const SEVERITIES = ['Low', 'Medium', 'High', 'Critical'];
    public const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];

    /** "Open bug" in the SRS glossary: work on it is not finished. */
    public const OPEN_STATUSES = ['Open', 'In Progress', 'Reopened'];

    public function __construct(
        public readonly int $id,
        public readonly int $projectId,
        public readonly string $title,
        public readonly string $description,
        public readonly string $severity,
        public readonly string $priority,
        public readonly string $status,
        public readonly int $reportedBy,
        public readonly ?int $assignedTo,
        public readonly ?string $deadline,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
        // Joined, read-only display fields
        public readonly ?string $projectName = null,
        public readonly ?string $projectKey = null,
        public readonly ?string $reporterName = null,
        public readonly ?string $assigneeName = null,
        public readonly ?string $assigneeJobTitle = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['project_id'],
            (string) $row['title'],
            (string) $row['description'],
            (string) $row['severity'],
            (string) $row['priority'],
            (string) $row['status'],
            (int) $row['reported_by'],
            isset($row['assigned_to']) ? (int) $row['assigned_to'] : null,
            $row['deadline'] ?? null,
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null,
            $row['project_name'] ?? null,
            $row['project_key'] ?? null,
            $row['reporter_name'] ?? null,
            $row['assignee_name'] ?? null,
            $row['assignee_job_title'] ?? null,
        );
    }

    public function displayId(): string
    {
        return display_id('BUG', $this->id);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    /** Past its deadline and still open (UR-5.4). */
    public function isOverdue(?string $today = null): bool
    {
        return $this->deadline !== null && $this->isOpen() && $this->deadline < ($today ?? date('Y-m-d'));
    }
}
