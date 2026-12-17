<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\Bug;

/**
 * Settings page: profile, preferences, notifications (personal) and system (admin) — FR-10.1 to FR-10.7.
 * Owner: Ali Ashraf Mahmoud. (The password form posts to AuthController::changePassword.)
 */
final class SettingsController extends Controller
{
    /** Session timeout choices of Table 11, in hours (0 = never). */
    public const TIMEOUTS = ['0' => 'Never (until log out)', '1' => '1 hour', '8' => '8 hours', '24' => '24 hours', '168' => '7 days'];

    public const DATE_FORMATS = ['medium' => 'Oct 19, 2026', 'dmy' => '19/10/2026', 'iso' => '2026-10-19'];

    /** FR-10.4 notification types: preference column => label */
    public const NOTIFICATION_TYPES = [
        'notify_bug_assigned'    => ['Bug assigned to me', 'When someone assigns a bug to you.'],
        'notify_status_changed'  => ['Status changes', 'When a bug you reported or work on changes status.'],
        'notify_new_comment'     => ['New comments', 'When someone comments on a bug you reported or work on.'],
        'notify_project_updates' => ['Project updates', 'Saved for later; no project notifications are sent yet.'],
        'notify_weekly_summary'  => ['Weekly summary', 'Saved for later; the weekly summary is not sent yet.'],
    ];

    public const CHANNELS = ['in-app' => 'In-app', 'email' => 'Email', 'both' => 'Both'];

    public function index(): void
    {
        $user = $this->user();
        $this->render('settings/index', [
            'title'       => 'Settings',
            'pageId'      => 'settings',
            'user'        => $user,
            'preferences' => $this->app->users()->preferences($user->id),
            'system'      => $this->app->settings()->all(),
            'isAdmin'     => $this->can('settings.system'),
        ]);
    }

    public function updateProfile(): void
    {
        // FR-10.2: name 3-60, job title up to 60. Email and role are never read from the form.
        $data = $this->validate($this->request->all(), [
            'name'      => 'required|min:3|max:60',
            'job_title' => 'nullable|max:60',
        ], '/settings#profile', ['name' => 'Full name']);

        $this->app->users()->update($this->user()->id, ['name' => $data['name'], 'job_title' => $data['job_title']]);
        Auth::refresh();
        Flash::set('success', 'Your profile was saved.');
        $this->redirect('/settings#profile');
    }

    public function updatePreferences(): void
    {
        $data = $this->validate($this->request->all(), [
            'date_format' => 'required|in:' . implode(',', array_keys(self::DATE_FORMATS)),
        ], '/settings#preferences');

        $this->app->users()->savePreferences($this->user()->id, [
            'date_format'       => $data['date_format'],
            'sidebar_collapsed' => $this->request->input('sidebar_collapsed') === '1' ? 1 : 0,
        ]);
        Flash::set('success', 'Your preferences were saved.');
        $this->redirect('/settings#preferences');
    }

    public function updateNotifications(): void
    {
        $data = $this->validate($this->request->all(), [
            'notify_channel' => 'required|in:' . implode(',', array_keys(self::CHANNELS)),
        ], '/settings#notifications', ['notify_channel' => 'Delivery channel']);

        $preferences = ['notify_channel' => $data['notify_channel']];
        foreach (array_keys(self::NOTIFICATION_TYPES) as $column) {
            $preferences[$column] = $this->request->input($column) === '1' ? 1 : 0; // unticked boxes are not sent
        }
        $this->app->users()->savePreferences($this->user()->id, $preferences);
        Flash::set('success', 'Your notification settings were saved.');
        $this->redirect('/settings#notifications');
    }

    /** FR-10.5 "Send test notification". */
    public function testNotification(): void
    {
        $result = $this->app->notifications()->sendTest($this->user());
        match ($result) {
            'sent'       => Flash::set('success', 'Test notification sent. Check the bell in the top bar.'),
            'all_off'    => Flash::set('warning', 'Every notification type is turned off, so nothing was sent.'),
            'email_only' => Flash::set('warning', 'Your channel is Email only. Email delivery is not part of this version, so choose In-app or Both to see notifications.'),
        };
        $this->redirect('/settings#notifications');
    }

    /** FR-10.6, Table 11. The route is protected by 'can:settings.system' (admins only). */
    public function updateSystem(): void
    {
        $data = $this->validate($this->request->all(), [
            'app_name'              => 'required|min:2|max:30',
            'session_timeout_hours' => 'required|in:' . implode(',', array_keys(self::TIMEOUTS)),
            'default_bug_priority'  => 'required|in:' . implode(',', Bug::PRIORITIES),
            'default_bug_severity'  => 'required|in:' . implode(',', Bug::SEVERITIES),
            'max_attachment_mb'     => 'required|int|between:1,25',
        ], '/settings#system', [
            'app_name' => 'Application name', 'session_timeout_hours' => 'Session timeout',
            'default_bug_priority' => 'Default bug priority', 'default_bug_severity' => 'Default bug severity',
            'max_attachment_mb' => 'Max attachment size',
        ]);

        $data['allow_registration'] = $this->request->input('allow_registration') === '1' ? '1' : '0';
        $this->app->settings()->save(array_map('strval', $data));
        Flash::set('success', 'System settings were saved. They apply to every user.');
        $this->redirect('/settings#system');
    }
}
