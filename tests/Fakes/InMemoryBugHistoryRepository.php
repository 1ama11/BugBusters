<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Repositories\Contracts\BugHistoryRepositoryInterface;

/** Records every history entry as a plain array so tests can assert on it. */
final class InMemoryBugHistoryRepository implements BugHistoryRepositoryInterface
{
    /** @var list<array{bug_id: int, by: int, field: string, old: ?string, new: ?string, note: ?string}> */
    public array $entries = [];

    public function forBug(int $bugId): array
    {
        return [];
    }

    public function add(int $bugId, int $changedBy, string $field, ?string $oldValue, ?string $newValue, ?string $note = null): void
    {
        $this->entries[] = ['bug_id' => $bugId, 'by' => $changedBy, 'field' => $field, 'old' => $oldValue, 'new' => $newValue, 'note' => $note];
    }

    public function recent(int $limit): array
    {
        return [];
    }
}
