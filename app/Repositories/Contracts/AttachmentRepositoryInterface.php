<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Attachment;

interface AttachmentRepositoryInterface
{
    /** @return list<Attachment> */
    public function forBug(int $bugId): array;

    public function find(int $id): ?Attachment;

    /** @param array{bug_id: int, uploaded_by: int, original_name: string, stored_name: string, mime_type: string, size_bytes: int} $data */
    public function create(array $data): int;

    public function delete(int $id): void;
}
