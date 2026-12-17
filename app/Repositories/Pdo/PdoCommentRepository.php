<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\Comment;
use App\Repositories\Contracts\CommentRepositoryInterface;
use PDO;

final class PdoCommentRepository implements CommentRepositoryInterface
{
    private const SELECT = 'SELECT c.*, u.name AS author_name, u.role AS author_role FROM comments c JOIN users u ON u.id = c.user_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forBug(int $bugId): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE c.bug_id = ? ORDER BY c.created_at, c.id');
        $stmt->execute([$bugId]);
        return array_map(Comment::fromRow(...), $stmt->fetchAll());
    }

    public function find(int $id): ?Comment
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE c.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Comment::fromRow($row) : null;
    }

    public function create(int $bugId, int $userId, string $body): int
    {
        $this->pdo->prepare('INSERT INTO comments (bug_id, user_id, body) VALUES (?, ?, ?)')->execute([$bugId, $userId, $body]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $body): void
    {
        $this->pdo->prepare('UPDATE comments SET body = ?, updated_at = NOW() WHERE id = ?')->execute([$body, $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
    }
}
