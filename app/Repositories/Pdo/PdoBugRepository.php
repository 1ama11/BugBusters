<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\Bug;
use App\Repositories\Contracts\BugRepositoryInterface;
use PDO;

final class PdoBugRepository implements BugRepositoryInterface
{
    /** Bug columns joined with the names the pages display. */
    private const SELECT = 'SELECT b.*, p.name AS project_name, p.project_key,
            r.name AS reporter_name, a.name AS assignee_name, a.job_title AS assignee_job_title
        FROM bugs b
        JOIN projects p ON p.id = b.project_id
        JOIN users r ON r.id = b.reported_by
        LEFT JOIN users a ON a.id = b.assigned_to';

    /** FR-8.5 sort options. FIELD() orders Critical > High > Medium > Low. */
    private const SORTS = [
        'newest'   => 'b.created_at DESC, b.id DESC',
        'oldest'   => 'b.created_at ASC, b.id ASC',
        'priority' => "FIELD(b.priority, 'Critical', 'High', 'Medium', 'Low'), b.created_at DESC",
        'severity' => "FIELD(b.severity, 'Critical', 'High', 'Medium', 'Low'), b.created_at DESC",
    ];

    private const UPDATABLE = ['title', 'description', 'severity', 'priority', 'project_id', 'assigned_to', 'deadline'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?Bug
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE b.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Bug::fromRow($row) : null;
    }

    public function search(array $filters, string $sort, int $page, int $perPage): array
    {
        [$where, $args] = $this->buildWhere($filters);

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM bugs b' . $where);
        $count->execute($args);
        $total = (int) $count->fetchColumn();

        $order = self::SORTS[$sort] ?? self::SORTS['newest'];
        $offset = max(0, ($page - 1) * $perPage);
        // LIMIT values are ints we computed ourselves, so they are safe to inline
        $stmt = $this->pdo->prepare(self::SELECT . $where . " ORDER BY $order LIMIT $perPage OFFSET $offset");
        $stmt->execute($args);

        return ['items' => array_map(Bug::fromRow(...), $stmt->fetchAll()), 'total' => $total];
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function buildWhere(array $filters): array
    {
        $where = [];
        $args = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            // FR-8.2: title, description or ID ("BUG-007", "bug-7" or "7")
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $condition = '(b.title LIKE ? OR b.description LIKE ?';
            array_push($args, $like, $like);
            if (preg_match('/^(?:BUG-)?0*(\d+)$/i', $q, $m) === 1) {
                $condition .= ' OR b.id = ?';
                $args[] = (int) $m[1];
            }
            $where[] = $condition . ')';
        }
        foreach (['status', 'severity', 'priority', 'project_id', 'assigned_to', 'reported_by'] as $column) {
            if (($filters[$column] ?? '') !== '' && $filters[$column] !== null) {
                $where[] = "b.$column = ?";
                $args[] = $filters[$column];
            }
        }
        if (!empty($filters['open_only'])) {
            $where[] = "b.status IN ('Open', 'In Progress', 'Reopened')";
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $args];
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO bugs (project_id, title, description, severity, priority, status, reported_by, assigned_to, deadline)
             VALUES (?, ?, ?, ?, ?, \'Open\', ?, ?, ?)'
        );
        $stmt->execute([
            $data['project_id'], $data['title'], $data['description'], $data['severity'], $data['priority'],
            $data['reported_by'], $data['assigned_to'] ?? null, $data['deadline'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data = array_intersect_key($data, array_flip(self::UPDATABLE));
        if ($data === []) {
            return;
        }
        $sets = implode(', ', array_map(static fn ($column) => "$column = ?", array_keys($data)));
        $this->pdo->prepare("UPDATE bugs SET $sets, updated_at = NOW() WHERE id = ?")->execute([...array_values($data), $id]);
    }

    public function updateStatus(int $id, string $expected, string $new): bool
    {
        // The WHERE on the old status makes this an optimistic lock (FR-6.4)
        $stmt = $this->pdo->prepare('UPDATE bugs SET status = ?, updated_at = NOW() WHERE id = ? AND status = ?');
        $stmt->execute([$new, $id, $expected]);
        return $stmt->rowCount() === 1;
    }

    public function delete(int $id): void
    {
        // comments, history, attachments and notifications go with it (ON DELETE CASCADE)
        $this->pdo->prepare('DELETE FROM bugs WHERE id = ?')->execute([$id]);
    }

    public function openAssignedTo(int $userId, int $limit): array
    {
        $stmt = $this->pdo->prepare(
            self::SELECT . " WHERE b.assigned_to = ? AND b.status IN ('Open', 'In Progress', 'Reopened')
                             ORDER BY b.updated_at DESC LIMIT " . (int) $limit
        );
        $stmt->execute([$userId]);
        return array_map(Bug::fromRow(...), $stmt->fetchAll());
    }

    public function overdue(int $limit): array
    {
        $stmt = $this->pdo->query(
            self::SELECT . " WHERE b.deadline < CURDATE() AND b.status IN ('Open', 'In Progress', 'Reopened')
                             ORDER BY b.deadline ASC LIMIT " . (int) $limit
        );
        return array_map(Bug::fromRow(...), $stmt->fetchAll());
    }

    public function recentForProject(int $projectId, int $limit): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE b.project_id = ? ORDER BY b.updated_at DESC LIMIT ' . (int) $limit);
        $stmt->execute([$projectId]);
        return array_map(Bug::fromRow(...), $stmt->fetchAll());
    }
}
