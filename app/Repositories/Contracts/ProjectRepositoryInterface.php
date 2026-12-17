<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Project;

interface ProjectRepositoryInterface
{
    public function find(int $id): ?Project;

    /** @return list<Project> */
    public function all(): array;

    /** @return array<int, array{total: int, open: int, done: int, critical_open: int}> keyed by project id */
    public function bugStats(): array;

    /** @param array<string, mixed> $data @param list<int> $memberIds */
    public function create(array $data, array $memberIds): int;

    /** @param array<string, mixed> $data @param list<int> $memberIds */
    public function update(int $id, array $data, array $memberIds): void;

    public function delete(int $id): void;

    public function countBugs(int $id): int;
}
