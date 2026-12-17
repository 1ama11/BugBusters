<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\BugHistory;
use App\Repositories\Contracts\BugHistoryRepositoryInterface;
use PDO;

final class PdoBugHistoryRepository implements BugHistoryRepositoryInterface
{
    private const SELECT = 'SELECT h.*, u.name AS changed_by_name, b.title AS bug_title
        FROM bug_history h JOIN users u ON u.id = h.changed_by JOIN bugs b ON b.id = h.bug_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forBug(int $bugId): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE h.bug_id = ? ORDER BY h.created_at, h.id');
        $stmt->execute([$bugId]);
        return array_map(BugHistory::fromRow(...), $stmt->fetchAll());
    }

    public function add(int $bugId, int $changedBy, string $field, ?string $oldValue, ?string $newValue, ?string $note = null): void
    {
        $this->pdo->prepare(
            'INSERT INTO bug_history (bug_id, changed_by, field, old_value, new_value, note) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$bugId, $changedBy, $field, $oldValue, $newValue, $note !== '' ? $note : null]);
    }

    public function recent(int $limit): array
    {
        $stmt = $this->pdo->query(
            self::SELECT . " WHERE h.field IN ('created', 'status', 'assigned_to') ORDER BY h.created_at DESC, h.id DESC LIMIT " . (int) $limit
        );
        return array_map(BugHistory::fromRow(...), $stmt->fetchAll());
    }
}
