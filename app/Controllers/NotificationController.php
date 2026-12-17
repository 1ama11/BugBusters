<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;

/**
 * In-app notifications (Abdelrahman Omar Mohamed): the bell in the top bar and this page.
 * Notifications are created by NotificationService (assignment, status change, comment, test)
 * according to each user's preferences (FR-5.8, FR-7.6, FR-10.4, FR-10.5). Email is out of scope.
 * Every query is limited to the signed-in user's own notifications (no IDOR).
 */
final class NotificationController extends Controller
{
    private const LIMIT = 50;

    public function index(): void
    {
        $this->render('notifications/index', [
            'title'         => 'Notifications',
            'pageId'        => 'notifications',
            'notifications' => $this->app->notifications()->latest($this->user()->id, self::LIMIT),
            'limit'         => self::LIMIT,
        ]);
    }

    public function markRead(int $id): void
    {
        $this->app->notifications()->markRead($id, $this->user()->id); // WHERE id = ? AND user_id = ?
        $this->redirect('/notifications');
    }

    public function markAllRead(): void
    {
        $this->app->notifications()->markAllRead($this->user()->id);
        Flash::set('success', 'All notifications were marked as read.');
        $this->redirect($this->safeBack());
    }

    /** Return to the page the form was posted from, if it is one of ours. */
    private function safeBack(): string
    {
        $path = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
        $base = rtrim((string) \App\Core\Config::get('app.base_path', ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return preg_match('#^/[A-Za-z0-9/_-]*$#', $path) && !str_starts_with($path, '//') ? $path : '/notifications';
    }
}
