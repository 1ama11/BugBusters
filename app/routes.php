<?php

declare(strict_types=1);

use App\Controllers\AttachmentController;
use App\Controllers\AuthController;
use App\Controllers\BugController;
use App\Controllers\BugDetailsController;
use App\Controllers\CommentController;
use App\Controllers\DashboardController;
use App\Controllers\NotificationController;
use App\Controllers\ProjectController;
use App\Controllers\ReportController;
use App\Controllers\SettingsController;
use App\Controllers\UserController;
use App\Core\Router;

/*
 * All URLs of the application. Middleware runs left to right before the controller:
 *   auth        -> must be signed in
 *   guest       -> must NOT be signed in
 *   can:<perm>  -> role must have this permission (PermissionService)
 *   csrf        -> added automatically to every POST route
 * Record-level checks (e.g. "may this user update THIS bug?") happen inside the controllers.
 */
return static function (Router $r): void {
    // Authentication (Ahmed)
    $r->get('/', [AuthController::class, 'home']);
    $r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
    $r->post('/login', [AuthController::class, 'login'], ['guest']);
    $r->get('/register', [AuthController::class, 'showRegister'], ['guest']);
    $r->post('/register', [AuthController::class, 'register'], ['guest']);
    $r->post('/logout', [AuthController::class, 'logout'], ['auth']);

    // Dashboard (Yahia)
    $r->get('/dashboard', [DashboardController::class, 'index'], ['auth']);

    // Bugs (Youssef: list + report; Abdelrahman: details, status, assignment)
    $r->get('/bugs', [BugController::class, 'index'], ['auth', 'can:bugs.view']);
    $r->get('/bugs/create', [BugController::class, 'create'], ['auth', 'can:bugs.report']);
    $r->post('/bugs', [BugController::class, 'store'], ['auth', 'can:bugs.report']);
    $r->get('/bugs/{id}', [BugDetailsController::class, 'show'], ['auth', 'can:bugs.view']);
    $r->get('/bugs/{id}/edit', [BugController::class, 'edit'], ['auth', 'can:bugs.update']);
    $r->post('/bugs/{id}/update', [BugController::class, 'update'], ['auth', 'can:bugs.update']);
    $r->post('/bugs/{id}/delete', [BugController::class, 'destroy'], ['auth', 'can:bugs.delete']);
    $r->post('/bugs/{id}/status', [BugDetailsController::class, 'changeStatus'], ['auth', 'can:bugs.update']);
    $r->post('/bugs/{id}/assign', [BugDetailsController::class, 'assign'], ['auth', 'can:bugs.assign']);

    // Comments and attachments (Abdelrahman)
    $r->post('/bugs/{id}/comments', [CommentController::class, 'store'], ['auth', 'can:comments.create']);
    $r->post('/comments/{id}/update', [CommentController::class, 'update'], ['auth', 'can:comments.manage']);
    $r->post('/comments/{id}/delete', [CommentController::class, 'destroy'], ['auth', 'can:comments.manage']);
    $r->post('/bugs/{id}/attachments', [AttachmentController::class, 'store'], ['auth', 'can:attachments.upload']);
    $r->get('/attachments/{id}', [AttachmentController::class, 'download'], ['auth', 'can:bugs.view']);
    $r->post('/attachments/{id}/delete', [AttachmentController::class, 'destroy'], ['auth', 'can:attachments.delete']);

    // Notifications (Abdelrahman)
    $r->get('/notifications', [NotificationController::class, 'index'], ['auth']);
    $r->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth']);
    $r->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], ['auth']);

    // Projects (Ali)
    $r->get('/projects', [ProjectController::class, 'index'], ['auth', 'can:projects.view']);
    $r->get('/projects/create', [ProjectController::class, 'create'], ['auth', 'can:projects.create']);
    $r->post('/projects', [ProjectController::class, 'store'], ['auth', 'can:projects.create']);
    $r->get('/projects/{id}', [ProjectController::class, 'show'], ['auth', 'can:projects.view']);
    $r->get('/projects/{id}/edit', [ProjectController::class, 'edit'], ['auth', 'can:projects.edit']);
    $r->post('/projects/{id}/update', [ProjectController::class, 'update'], ['auth', 'can:projects.edit']);
    $r->post('/projects/{id}/delete', [ProjectController::class, 'destroy'], ['auth', 'can:projects.delete']);

    // User management (Ali, Admin only)
    $r->get('/users', [UserController::class, 'index'], ['auth', 'can:users.manage']);
    $r->get('/users/{id}', [UserController::class, 'show'], ['auth', 'can:users.manage']);
    $r->get('/users/{id}/edit', [UserController::class, 'edit'], ['auth', 'can:users.manage']);
    $r->post('/users/{id}/update', [UserController::class, 'update'], ['auth', 'can:users.manage']);
    $r->post('/users/{id}/status', [UserController::class, 'toggleStatus'], ['auth', 'can:users.manage']);
    $r->post('/users/{id}/delete', [UserController::class, 'destroy'], ['auth', 'can:users.manage']);

    // Settings (Ali; password change: Ahmed)
    $r->get('/settings', [SettingsController::class, 'index'], ['auth']);
    $r->post('/settings/profile', [SettingsController::class, 'updateProfile'], ['auth']);
    $r->post('/settings/preferences', [SettingsController::class, 'updatePreferences'], ['auth']);
    $r->post('/settings/notifications', [SettingsController::class, 'updateNotifications'], ['auth']);
    $r->post('/settings/test-notification', [SettingsController::class, 'testNotification'], ['auth']);
    $r->post('/settings/password', [AuthController::class, 'changePassword'], ['auth']);
    $r->post('/settings/system', [SettingsController::class, 'updateSystem'], ['auth', 'can:settings.system']);

    // Reports (Yahia)
    $r->get('/reports', [ReportController::class, 'index'], ['auth', 'can:reports.view']);
};
