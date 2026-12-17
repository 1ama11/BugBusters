<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Comment;

interface CommentRepositoryInterface
{
    /** @return list<Comment> Oldest first (FR-7.1). */
    public function forBug(int $bugId): array;

    public function find(int $id): ?Comment;

    public function create(int $bugId, int $userId, string $body): int;

    public function update(int $id, string $body): void;

    public function delete(int $id): void;
}
