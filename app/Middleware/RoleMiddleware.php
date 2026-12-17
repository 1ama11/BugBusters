<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Request;
use App\Services\PermissionService;

/**
 * Route-level permission check ('can:users.manage').
 * Opening a page the role cannot use redirects to the dashboard (FR-0.2);
 * a forbidden POST action gets a 403 page.
 */
final class RoleMiddleware implements Middleware
{
    public function __construct(private readonly PermissionService $permissions, private readonly string $permission)
    {
    }

    public function handle(Request $request, callable $next): void
    {
        $user = Auth::user();
        if ($user === null || !$this->permissions->can($user, $this->permission)) {
            if ($request->isPost()) {
                throw new HttpException(403, 'You do not have permission to do this.');
            }
            Flash::set('error', 'You do not have access to that page.');
            header('Location: ' . url('/dashboard'));
            exit;
        }
        $next($request);
    }
}
