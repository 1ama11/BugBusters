<?php

declare(strict_types=1);

namespace App\Models;

final class Attachment
{
    public function __construct(
        public readonly int $id,
        public readonly int $bugId,
        public readonly int $uploadedBy,
        public readonly string $originalName,
        public readonly string $storedName,
        public readonly string $mimeType,
        public readonly int $sizeBytes,
        public readonly ?string $createdAt = null,
        public readonly ?string $uploaderName = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['bug_id'],
            (int) $row['uploaded_by'],
            (string) $row['original_name'],
            (string) $row['stored_name'],
            (string) $row['mime_type'],
            (int) $row['size_bytes'],
            $row['created_at'] ?? null,
            $row['uploader_name'] ?? null,
        );
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mimeType, 'image/');
    }
}
