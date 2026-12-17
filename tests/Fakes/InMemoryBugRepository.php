<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Bug;
use App\Repositories\Contracts\BugRepositoryInterface;

/** Bugs kept in an array. updateStatus() keeps the optimistic-lock behaviour of the real one. */
final class InMemoryBugRepository implements BugRepositoryInterface
{
    /** @var array<int, Bug> */
    public array $bugs = [];

    public function add(Bug ...$bugs): self
    {
        foreach ($bugs as $bug) {
            $this->bugs[$bug->id] = $bug;
        }
        return $this;
    }

    public function find(int $id): ?Bug
    {
        return $this->bugs[$id] ?? null;
    }

    public function search(array $filters, string $sort, int $page, int $perPage): array
    {
        return ['items' => array_values($this->bugs), 'total' => count($this->bugs)];
    }

    public function create(array $data): int
    {
        $id = $this->bugs === [] ? 1 : max(array_keys($this->bugs)) + 1;
        $this->bugs[$id] = Make::bug($id, 'Open', $data['reported_by'], null, $data);
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $this->bugs[$id] = $this->with($this->bugs[$id], $data);
    }

    public function updateStatus(int $id, string $expected, string $new): bool
    {
        if (($this->bugs[$id] ?? null)?->status !== $expected) {
            return false;
        }
        $this->bugs[$id] = $this->with($this->bugs[$id], ['status' => $new]);
        return true;
    }

    public function delete(int $id): void
    {
        unset($this->bugs[$id]);
    }

    public function openAssignedTo(int $userId, int $limit): array
    {
        return [];
    }

    public function overdue(int $limit): array
    {
        return [];
    }

    public function recentForProject(int $projectId, int $limit): array
    {
        return [];
    }

    private function with(Bug $b, array $d): Bug
    {
        return new Bug($b->id, $d['project_id'] ?? $b->projectId, $d['title'] ?? $b->title, $d['description'] ?? $b->description,
            $d['severity'] ?? $b->severity, $d['priority'] ?? $b->priority, $d['status'] ?? $b->status, $b->reportedBy,
            array_key_exists('assigned_to', $d) ? $d['assigned_to'] : $b->assignedTo,
            array_key_exists('deadline', $d) ? $d['deadline'] : $b->deadline, $b->createdAt, $b->updatedAt);
    }
}
