<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use PDO;

final class PdoProjectRepository implements ProjectRepositoryInterface
{
    private const SELECT = 'SELECT p.*, u.name AS manager_name FROM projects p JOIN users u ON u.id = p.manager_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?Project
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Project::fromRow($row, $this->memberIds()[$id] ?? []) : null;
    }

    public function all(): array
    {
        $members = $this->memberIds();
        $rows = $this->pdo->query(self::SELECT . ' ORDER BY p.updated_at DESC')->fetchAll();
        return array_map(static fn (array $row) => Project::fromRow($row, $members[(int) $row['id']] ?? []), $rows);
    }

    public function bugStats(): array
    {
        $rows = $this->pdo->query(
            "SELECT project_id,
                    COUNT(*) AS total,
                    SUM(status IN ('Open', 'In Progress', 'Reopened')) AS open,
                    SUM(status IN ('Resolved', 'Closed')) AS done,
                    SUM(severity = 'Critical' AND status IN ('Open', 'In Progress', 'Reopened')) AS critical_open
             FROM bugs GROUP BY project_id"
        )->fetchAll();

        $stats = [];
        foreach ($rows as $row) {
            $stats[(int) $row['project_id']] = [
                'total' => (int) $row['total'], 'open' => (int) $row['open'],
                'done' => (int) $row['done'], 'critical_open' => (int) $row['critical_open'],
            ];
        }
        return $stats;
    }

    public function create(array $data, array $memberIds): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO projects (project_key, name, description, status, manager_id) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$data['project_key'], $data['name'], $data['description'], $data['status'], $data['manager_id']]);
        $id = (int) $this->pdo->lastInsertId();
        $this->saveMembers($id, $memberIds);
        return $id;
    }

    public function update(int $id, array $data, array $memberIds): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE projects SET project_key = ?, name = ?, description = ?, status = ?, manager_id = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$data['project_key'], $data['name'], $data['description'], $data['status'], $data['manager_id'], $id]);
        $this->saveMembers($id, $memberIds);
    }

    public function delete(int $id): void
    {
        // project_members rows are removed by ON DELETE CASCADE; bugs block the delete (RESTRICT)
        $this->pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
    }

    public function countBugs(int $id): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM bugs WHERE project_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /** Replace the whole team of a project. */
    private function saveMembers(int $projectId, array $memberIds): void
    {
        $this->pdo->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
        $insert = $this->pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
        foreach (array_unique(array_map('intval', $memberIds)) as $userId) {
            $insert->execute([$projectId, $userId]);
        }
    }

    /** @return array<int, list<int>> project id => member user ids */
    private function memberIds(): array
    {
        $map = [];
        foreach ($this->pdo->query('SELECT project_id, user_id FROM project_members ORDER BY user_id')->fetchAll() as $row) {
            $map[(int) $row['project_id']][] = (int) $row['user_id'];
        }
        return $map;
    }
}
