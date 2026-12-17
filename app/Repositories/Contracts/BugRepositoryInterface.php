<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Bug;

interface BugRepositoryInterface
{
    public function find(int $id): ?Bug;

    /**
     * Bug list with search, filters, sorting and pagination (FR-8.1 to FR-8.6).
     *
     * @param array{q?: string, status?: string, severity?: string, priority?: string, project_id?: int, assigned_to?: int, reported_by?: int, open_only?: bool} $filters
     * @param string $sort newest | oldest | priority | severity
     * @return array{items: list<Bug>, total: int}
     */
    public function search(array $filters, string $sort, int $page, int $perPage): array;

    /** @param array<string, mixed> $data */
    public function create(array $data): int;

    /** @param array<string, mixed> $data Allowed keys: title, description, severity, priority, project_id, assigned_to, deadline */
    public function update(int $id, array $data): void;

    /**
     * Change the status only if it is still $expected (FR-6.4: refuse if someone else changed it).
     * Returns false when the bug's status was changed in the meantime.
     */
    public function updateStatus(int $id, string $expected, string $new): bool;

    public function delete(int $id): void;

    /** @return list<Bug> Open bugs assigned to a user, most recently updated first (FR-2.3). */
    public function openAssignedTo(int $userId, int $limit): array;

    /** @return list<Bug> Open bugs past their deadline. */
    public function overdue(int $limit): array;

    /** @return list<Bug> Most recently updated bugs of a project (FR-3.3). */
    public function recentForProject(int $projectId, int $limit): array;
}
