<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Starts the application for one request: session, signed-in user, routes,
 * and the error pages (403 / 404 / 419 / 500).
 */
final class App
{
    private Container $container;

    public function __construct()
    {
        $this->container = new Container();
    }

    public function run(): void
    {
        $debug = (bool) Config::get('app.debug', false);
        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting(E_ALL);
        // Prevent clickjacking and MIME sniffing
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');

        try {
            $settings = $this->container->settings()->all();
            Session::start((int) $settings['session_timeout_hours']);
            Auth::init($this->container->users());
            $this->shareViewData($settings);

            $router = new Router($this->container);
            (require dirname(__DIR__) . '/routes.php')($router);
            $router->dispatch(Request::fromGlobals());
        } catch (HttpException $e) {
            $this->renderError($e->status, $e->getMessage());
        } catch (Throwable $e) {
            $this->log($e);
            $this->renderError(500, $debug ? $e->getMessage() : 'Something went wrong on our side. Please try again.');
        }
    }

    /** Values every page needs: app name, current user, unread notifications, permissions. */
    private function shareViewData(array $settings): void
    {
        View::share('settings', $settings);
        View::share('appName', $settings['app_name']);
        View::share('permissions', $this->container->permissions());
        $user = Auth::user();
        View::share('currentUser', $user);
        if ($user !== null) {
            View::share('unreadCount', $this->container->notifications()->unreadCount($user->id));
            View::share('latestNotifications', $this->container->notifications()->latest($user->id, 6));
        }
    }

    private function renderError(int $status, string $message): void
    {
        $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Form expired', 500 => 'Server error'];
        http_response_code($status);
        try {
            echo View::render('errors/error', [
                'status'  => $status,
                'title'   => $titles[$status] ?? 'Error',
                'message' => $message !== '' ? $message : ($titles[$status] ?? 'Error'),
            ], 'layouts/auth');
        } catch (Throwable) {
            echo '<h1>' . $status . '</h1><p>' . htmlspecialchars($message) . '</p>';
        }
    }

    private function log(Throwable $e): void
    {
        $dir = (string) Config::get('logs_dir', dirname(__DIR__, 2) . '/storage/logs');
        $line = sprintf("[%s] %s in %s:%d\n%s\n\n", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND);
    }
}
