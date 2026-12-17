<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Repositories\Contracts\ReportRepositoryInterface;
use PDO;

final class PdoReportRepository implements ReportRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function countByStatus(): array
    {
        return array_map('intval', $this->pdo->query('SELECT status, COUNT(*) FROM bugs GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function countBySeverity(): array
    {
        return array_map('intval', $this->pdo->query('SELECT severity, COUNT(*) FROM bugs GROUP BY severity')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function countCriticalOpen(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM bugs WHERE severity = 'Critical' AND status IN ('Open', 'In Progress', 'Reopened')"
        )->fetchColumn();
    }

    public function countReportedSince(string $since): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM bugs WHERE created_at >= ?');
        $stmt->execute([$since]);
        return (int) $stmt->fetchColumn();
    }

    public function byProject(): array
    {
        $rows = $this->pdo->query(
            "SELECT p.id, p.name, p.project_key,
                    COUNT(b.id) AS total,
                    COALESCE(SUM(b.status IN ('Open', 'In Progress', 'Reopened')), 0) AS open,
                    COALESCE(SUM(b.severity = 'Critical' AND b.status IN ('Open', 'In Progress', 'Reopened')), 0) AS critical_open,
                    COALESCE(SUM(b.status IN ('Resolved', 'Closed')), 0) AS done
             FROM projects p LEFT JOIN bugs b ON b.project_id = p.id
             GROUP BY p.id, p.name, p.project_key
             ORDER BY total DESC, p.name"
        )->fetchAll();
        return array_map(static fn (array $r) => [
            'id' => (int) $r['id'], 'name' => $r['name'], 'project_key' => $r['project_key'],
            'total' => (int) $r['total'], 'open' => (int) $r['open'],
            'critical_open' => (int) $r['critical_open'], 'done' => (int) $r['done'],
        ], $rows);
    }

    public function byAssignee(): array
    {
        $rows = $this->pdo->query(
            "SELECT u.name, COUNT(*) AS total, SUM(b.status IN ('Open', 'In Progress', 'Reopened')) AS open
             FROM bugs b LEFT JOIN users u ON u.id = b.assigned_to
             GROUP BY b.assigned_to, u.name
             ORDER BY total DESC, u.name"
        )->fetchAll();
        return array_map(static fn (array $r) => ['name' => $r['name'], 'total' => (int) $r['total'], 'open' => (int) $r['open']], $rows);
    }

    public function resolutionHours(): array
    {
        // FR-9.2: creation -> FIRST time the bug became Resolved or Closed
        $rows = $this->pdo->query(
            "SELECT TIMESTAMPDIFF(MINUTE, b.created_at, MIN(h.created_at)) / 60 AS hours
             FROM bugs b JOIN bug_history h ON h.bug_id = b.id
             WHERE h.field = 'status' AND h.new_value IN ('Resolved', 'Closed')
             GROUP BY b.id, b.created_at"
        )->fetchAll(PDO::FETCH_COLUMN);
        return array_map('floatval', $rows);
    }

    public function monthlyTrend(string $since): array
    {
        $trend = [];
        $reported = $this->pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) FROM bugs WHERE created_at >= ? GROUP BY ym");
        $reported->execute([$since]);
        foreach ($reported->fetchAll(PDO::FETCH_KEY_PAIR) as $month => $count) {
            $trend[$month]['reported'] = (int) $count;
        }
        // A bug counts as resolved in the month it FIRST became Resolved or Closed
        $resolved = $this->pdo->prepare(
            "SELECT DATE_FORMAT(first_done, '%Y-%m') AS ym, COUNT(*) FROM (
                 SELECT MIN(created_at) AS first_done FROM bug_history
                 WHERE field = 'status' AND new_value IN ('Resolved', 'Closed') GROUP BY bug_id
             ) t WHERE first_done >= ? GROUP BY ym"
        );
        $resolved->execute([$since]);
        foreach ($resolved->fetchAll(PDO::FETCH_KEY_PAIR) as $month => $count) {
            $trend[$month]['resolved'] = (int) $count;
        }
        return $trend;
    }
}
