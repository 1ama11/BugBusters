<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;

/** Rejects any POST without the session's CSRF token (added to every POST route by the Router). */
final class CsrfMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): void
    {
        $token = $request->input('_token');
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            throw new HttpException(419, 'Your form expired. Please go back, reload the page and try again.');
        }
        $next($request);
    }
}
