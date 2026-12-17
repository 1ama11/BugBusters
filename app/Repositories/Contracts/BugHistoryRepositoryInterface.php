<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\BugHistory;

interface BugHistoryRepositoryInterface
{
    /** @return list<BugHistory> Oldest first (FR-6.7). */
    public function forBug(int $bugId): array;

    public function add(int $bugId, int $changedBy, string $field, ?string $oldValue, ?string $newValue, ?string $note = null): void;

    /** @return list<BugHistory> Newest first, for the dashboard activity feed (FR-2.4). */
    public function recent(int $limit): array;
}
