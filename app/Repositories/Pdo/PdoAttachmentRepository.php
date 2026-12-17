<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\Attachment;
use App\Repositories\Contracts\AttachmentRepositoryInterface;
use PDO;

final class PdoAttachmentRepository implements AttachmentRepositoryInterface
{
    private const SELECT = 'SELECT a.*, u.name AS uploader_name FROM attachments a JOIN users u ON u.id = a.uploaded_by';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forBug(int $bugId): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE a.bug_id = ? ORDER BY a.created_at, a.id');
        $stmt->execute([$bugId]);
        return array_map(Attachment::fromRow(...), $stmt->fetchAll());
    }

    public function find(int $id): ?Attachment
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE a.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Attachment::fromRow($row) : null;
    }

    public function create(array $data): int
    {
        $this->pdo->prepare(
            'INSERT INTO attachments (bug_id, uploaded_by, original_name, stored_name, mime_type, size_bytes) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$data['bug_id'], $data['uploaded_by'], $data['original_name'], $data['stored_name'], $data['mime_type'], $data['size_bytes']]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM attachments WHERE id = ?')->execute([$id]);
    }
}
