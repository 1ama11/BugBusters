<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\Middleware;

/**
 * Maps "METHOD /path/{id}" to a controller method and runs the route's middleware first.
 *
 *   $router->get('/bugs/{id}', [BugController::class, 'show'], ['auth']);
 *
 * Every POST route automatically gets the 'csrf' middleware, so no form can forget it.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: array{0: class-string, 1: string}, middleware: list<string>}> */
    private array $routes = [];

    public function __construct(private readonly Container $container)
    {
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, ['csrf', ...$middleware]);
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method || !preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            // Route parameters ({id}) are always digits, passed to the controller as ints
            $params = array_map('intval', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
            $this->runPipeline($route, $request, array_values($params));
            return;
        }
        throw new HttpException(404, 'Page not found.');
    }

    /**
     * Chain of Responsibility: each middleware either stops the request (redirect / 403)
     * or calls $next to pass it on. The controller is the last link of the chain.
     */
    private function runPipeline(array $route, Request $request, array $params): void
    {
        [$class, $method] = $route['handler'];
        $next = function (Request $request) use ($class, $method, $params): void {
            $controller = new $class($this->container, $request);
            $controller->$method(...$params);
        };

        foreach (array_reverse($route['middleware']) as $name) {
            $middleware = $this->container->middleware($name);
            $inner = $next;
            $next = static fn (Request $request) => $middleware->handle($request, $inner);
        }
        $next($request);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        // '/bugs/{id}/edit' -> '#^/bugs/(?P<id>\d+)/edit$#'
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $path) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'middleware' => $middleware];
    }
}
