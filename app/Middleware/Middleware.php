<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

/**
 * One link of the request chain. Call $next($request) to continue, or stop by
 * redirecting / throwing an HttpException.
 */
interface Middleware
{
    /** @param callable(Request): void $next */
    public function handle(Request $request, callable $next): void;
}
