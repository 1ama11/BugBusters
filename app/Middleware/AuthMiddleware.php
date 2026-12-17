<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Session;

/** Only signed-in users get through; others go to the login page and come back afterwards. */
final class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): void
    {
        if (!Auth::check()) {
            if (!$request->isPost()) {
                Session::set('_intended', $request->fullPath());
            }
            Flash::set('info', 'Please sign in to continue.');
            header('Location: ' . url('/login'));
            exit;
        }
        $next($request);
    }
}
