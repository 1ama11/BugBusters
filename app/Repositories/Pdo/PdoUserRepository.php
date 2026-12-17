<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use PDO;

final class PdoUserRepository implements UserRepositoryInterface
{
    /** Columns a user list may be sorted by (FR-2.7); anything else falls back to name. */
    private const SORTABLE = ['name', 'email', 'role', 'status', 'created_at', 'last_login_at'];

    /** Columns update() may change; protects against unexpected keys. */
    private const UPDATABLE = ['name', 'job_title', 'role', 'status', 'password_hash'];

    private const PREFERENCE_COLUMNS = [
        'date_format', 'sidebar_collapsed', 'notify_bug_assigned', 'notify_status_changed',
        'notify_new_comment', 'notify_project_updates', 'notify_weekly_summary', 'notify_channel',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([trim($email)]);
        $row = $stmt->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function search(array $filters, string $sort = 'name', string $direction = 'asc'): array
    {
        $where = [];
        $args = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(name LIKE ? OR email LIKE ?)';
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            array_push($args, $like, $like);
        }
        foreach (['role', 'status'] as $column) {
            if (($filters[$column] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $filters[$column];
            }
        }
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'name';
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $sql = 'SELECT * FROM users' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $sort $direction, id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return array_map(User::fromRow(...), $stmt->fetchAll());
    }

    public function listByRoles(array $roles, bool $activeOnly = true): array
    {
        if ($roles === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $sql = "SELECT * FROM users WHERE role IN ($placeholders)" . ($activeOnly ? " AND status = 'Active'" : '') . ' ORDER BY name';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($roles));
        return array_map(User::fromRow(...), $stmt->fetchAll());
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, job_title) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$data['name'], $data['email'], $data['password_hash'], $data['role'], $data['job_title'] ?? null]);
        $id = (int) $this->pdo->lastInsertId();
        $this->pdo->prepare('INSERT INTO user_preferences (user_id) VALUES (?)')->execute([$id]);
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $data = array_intersect_key($data, array_flip(self::UPDATABLE));
        if ($data === []) {
            return;
        }
        $sets = implode(', ', array_map(static fn ($column) => "$column = ?", array_keys($data)));
        $this->pdo->prepare("UPDATE users SET $sets WHERE id = ?")->execute([...array_values($data), $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public function hasActivity(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM bugs WHERE reported_by = :a OR assigned_to = :b)
                  + (SELECT COUNT(*) FROM comments WHERE user_id = :c)
                  + (SELECT COUNT(*) FROM bug_history WHERE changed_by = :d)
                  + (SELECT COUNT(*) FROM attachments WHERE uploaded_by = :e)
                  + (SELECT COUNT(*) FROM projects WHERE manager_id = :f)'
        );
        $stmt->execute(['a' => $id, 'b' => $id, 'c' => $id, 'd' => $id, 'e' => $id, 'f' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'")->fetchColumn();
    }

    public function recordLogin(int $id): void
    {
        $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function stats(): array
    {
        $row = $this->pdo->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'Active'), 0) AS active,
                    COALESCE(SUM(status = 'Inactive'), 0) AS inactive,
                    COALESCE(SUM(role = 'Admin'), 0) AS admins
             FROM users"
        )->fetch();
        return array_map('intval', $row);
    }

    public function preferences(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM user_preferences WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }

    public function savePreferences(int $userId, array $preferences): void
    {
        $preferences = array_intersect_key($preferences, array_flip(self::PREFERENCE_COLUMNS));
        if ($preferences === []) {
            return;
        }
        $sets = implode(', ', array_map(static fn ($column) => "$column = ?", array_keys($preferences)));
        $this->pdo->prepare("UPDATE user_preferences SET $sets WHERE user_id = ?")
            ->execute([...array_values($preferences), $userId]);
    }
}
