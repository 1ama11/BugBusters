<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

/** SQL aggregation for the dashboard and the Reports page. */
interface ReportRepositoryInterface
{
    /** @return array<string, int> status => count */
    public function countByStatus(): array;

    /** @return array<string, int> severity => count */
    public function countBySeverity(): array;

    public function countCriticalOpen(): int;

    public function countReportedSince(string $since): int;

    /** @return list<array{id: int, name: string, project_key: string, total: int, open: int, critical_open: int, done: int}> */
    public function byProject(): array;

    /** @return list<array{name: ?string, total: int, open: int}> Unassigned bugs have name null. */
    public function byAssignee(): array;

    /** @return list<float> Hours from creation to the FIRST Resolved/Closed entry, per finished bug (FR-9.2). */
    public function resolutionHours(): array;

    /** @return array<string, array{reported: int, resolved: int}> 'YYYY-MM' => counts, since $since. */
    public function monthlyTrend(string $since): array;
}
