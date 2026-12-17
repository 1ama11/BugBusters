<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\Middleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\Contracts\AttachmentRepositoryInterface;
use App\Repositories\Contracts\BugHistoryRepositoryInterface;
use App\Repositories\Contracts\BugRepositoryInterface;
use App\Repositories\Contracts\CommentRepositoryInterface;
use App\Repositories\Contracts\LoginAttemptRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Pdo\PdoAttachmentRepository;
use App\Repositories\Pdo\PdoBugHistoryRepository;
use App\Repositories\Pdo\PdoBugRepository;
use App\Repositories\Pdo\PdoCommentRepository;
use App\Repositories\Pdo\PdoLoginAttemptRepository;
use App\Repositories\Pdo\PdoNotificationRepository;
use App\Repositories\Pdo\PdoProjectRepository;
use App\Repositories\Pdo\PdoReportRepository;
use App\Repositories\Pdo\PdoSettingsRepository;
use App\Repositories\Pdo\PdoUserRepository;
use App\Services\AttachmentService;
use App\Services\AuthService;
use App\Services\BugService;
use App\Services\BugWorkflow;
use App\Services\NotificationService;
use App\Services\PermissionService;
use App\Services\ReportService;
use App\Services\UserService;
use PDO;

/**
 * Builds every repository and service once per request and hands them to controllers.
 * This is the only class that knows the concrete PDO classes; everything else
 * depends on the repository interfaces.
 */
final class Container
{
    /** @var array<string, object> */
    private array $instances = [];

    public function db(): PDO
    {
        return Database::connection();
    }

    public function users(): UserRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoUserRepository($this->db()));
    }

    public function projects(): ProjectRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoProjectRepository($this->db()));
    }

    public function bugs(): BugRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoBugRepository($this->db()));
    }

    public function comments(): CommentRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoCommentRepository($this->db()));
    }

    public function history(): BugHistoryRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoBugHistoryRepository($this->db()));
    }

    public function attachments(): AttachmentRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoAttachmentRepository($this->db()));
    }

    public function notificationRepository(): NotificationRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoNotificationRepository($this->db()));
    }

    public function settings(): SettingsRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoSettingsRepository($this->db()));
    }

    public function loginAttempts(): LoginAttemptRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoLoginAttemptRepository($this->db()));
    }

    public function reportRepository(): ReportRepositoryInterface
    {
        return $this->once(__FUNCTION__, fn () => new PdoReportRepository($this->db()));
    }

    public function permissions(): PermissionService
    {
        return $this->once(__FUNCTION__, fn () => new PermissionService());
    }

    public function workflow(): BugWorkflow
    {
        return $this->once(__FUNCTION__, fn () => new BugWorkflow());
    }

    public function authService(): AuthService
    {
        return $this->once(__FUNCTION__, fn () => new AuthService($this->users(), $this->loginAttempts()));
    }

    public function notifications(): NotificationService
    {
        return $this->once(__FUNCTION__, fn () => new NotificationService($this->notificationRepository(), $this->users()));
    }

    public function bugService(): BugService
    {
        return $this->once(__FUNCTION__, fn () => new BugService(
            $this->bugs(), $this->history(), $this->users(), $this->notifications(), $this->workflow(), new PdoTransaction($this->db())
        ));
    }

    public function attachmentService(): AttachmentService
    {
        return $this->once(__FUNCTION__, fn () => new AttachmentService(
            $this->attachments(),
            (string) Config::get('uploads_dir', dirname(__DIR__, 2) . '/storage/uploads'),
            (int) $this->settings()->all()['max_attachment_mb'] * 1024 * 1024,
        ));
    }

    public function userService(): UserService
    {
        return $this->once(__FUNCTION__, fn () => new UserService($this->users()));
    }

    public function reports(): ReportService
    {
        return $this->once(__FUNCTION__, fn () => new ReportService($this->reportRepository()));
    }

    /** Middleware names used in routes: 'auth', 'guest', 'csrf', 'can:users.manage'. */
    public function middleware(string $name): Middleware
    {
        [$type, $argument] = array_pad(explode(':', $name, 2), 2, '');
        return match ($type) {
            'auth'  => new AuthMiddleware(),
            'guest' => new GuestMiddleware(),
            'csrf'  => new CsrfMiddleware(),
            'can'   => new RoleMiddleware($this->permissions(), $argument),
            default => throw new \InvalidArgumentException("Unknown middleware: $name"),
        };
    }

    /**
     * @template T of object
     * @param callable(): T $factory
     * @return T
     */
    private function once(string $key, callable $factory): object
    {
        return $this->instances[$key] ??= $factory();
    }
}
