<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

/** Login and register pages are for visitors; signed-in users go to the dashboard. */
final class GuestMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/dashboard'));
            exit;
        }
        $next($request);
    }
}
