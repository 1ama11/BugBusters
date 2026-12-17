<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bug;
use App\Repositories\Contracts\ReportRepositoryInterface;

/**
 * Turns the SQL aggregates into the numbers shown on the dashboard (FR-2.1, FR-2.2)
 * and the Reports page (FR-9.1 to FR-9.6).
 */
final class ReportService
{
    public function __construct(private readonly ReportRepositoryInterface $reports)
    {
    }

    /** @return array{total: int, open: int, critical_open: int, resolved: int, closed: int, by_status: array<string, array{count: int, percent: int}>} */
    public function dashboardStats(): array
    {
        $byStatus = $this->reports->countByStatus();
        $total = array_sum($byStatus);
        $breakdown = [];
        foreach (Bug::STATUSES as $status) {
            $count = $byStatus[$status] ?? 0;
            $breakdown[$status] = ['count' => $count, 'percent' => $total > 0 ? (int) round($count / $total * 100) : 0];
        }
        $open = 0;
        foreach (Bug::OPEN_STATUSES as $status) {
            $open += $byStatus[$status] ?? 0;
        }
        return [
            'total'         => $total,
            'open'          => $open,
            'critical_open' => $this->reports->countCriticalOpen(),
            'resolved'      => $byStatus['Resolved'] ?? 0,
            'closed'        => $byStatus['Closed'] ?? 0,
            'by_status'     => $breakdown,
        ];
    }

    /** Everything the Reports page needs. */
    public function reportData(): array
    {
        $byStatus = $this->reports->countByStatus();
        $total = array_sum($byStatus);
        $done = ($byStatus['Resolved'] ?? 0) + ($byStatus['Closed'] ?? 0);

        return [
            'avg_resolution_days' => $this->averageResolutionDays(),
            'critical_open'       => $this->reports->countCriticalOpen(),
            'reported_last_7'     => $this->reports->countReportedSince(date('Y-m-d H:i:s', strtotime('-7 days'))),
            'resolution_rate'     => $total > 0 ? (int) round($done / $total * 100) : 0,
            'resolved_count'      => $done,
            'total'               => $total,
            'by_status'           => $byStatus,
            'by_severity'         => $this->orderedSeverity(),
            'by_project'          => $this->withPercent($this->reports->byProject()),
            'by_assignee'         => $this->reports->byAssignee(),
            'trend'               => $this->lastSixMonths(),
        ];
    }

    /** FR-9.2: average in days with one decimal, or null when no bug was resolved yet. */
    public function averageResolutionDays(): ?float
    {
        $hours = $this->reports->resolutionHours();
        return $hours === [] ? null : round(array_sum($hours) / count($hours) / 24, 1);
    }

    /** @return array<string, int> Low..Critical, zero-filled (FR-9.5). */
    private function orderedSeverity(): array
    {
        $counts = $this->reports->countBySeverity();
        $ordered = [];
        foreach (Bug::SEVERITIES as $severity) {
            $ordered[$severity] = $counts[$severity] ?? 0;
        }
        return $ordered;
    }

    private function withPercent(array $projects): array
    {
        return array_map(static fn (array $p) => $p + [
            'percent_done' => $p['total'] > 0 ? (int) round($p['done'] / $p['total'] * 100) : 0,
        ], $projects);
    }

    /** @return list<array{label: string, reported: int, resolved: int}> The last six months, oldest first (FR-9.4). */
    private function lastSixMonths(): array
    {
        $firstMonth = new \DateTimeImmutable('first day of -5 months 00:00');
        $data = $this->reports->monthlyTrend($firstMonth->format('Y-m-d H:i:s'));
        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $firstMonth->modify("+$i months");
            $key = $month->format('Y-m');
            $months[] = [
                'label'    => $month->format('M Y'),
                'reported' => $data[$key]['reported'] ?? 0,
                'resolved' => $data[$key]['resolved'] ?? 0,
            ];
        }
        return $months;
    }
}
