<?php

declare(strict_types=1);

/*
 * Global helper functions used by views and controllers.
 * They are PHP versions of the Phase I helpers in js/ui.js, so the HTML stays the same.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;

/** Escape text for HTML output. EVERY piece of user data printed in a view goes through e(). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute URL path inside the app, e.g. url('/bugs/3') -> '/bugtrack/bugs/3' when base_path is '/bugtrack'. */
function url(string $path = '/', array $query = []): string
{
    $base = rtrim((string) Config::get('app.base_path', ''), '/');
    $qs = $query ? '?' . http_build_query($query) : '';
    return $base . '/' . ltrim($path, '/') . $qs;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

/** Hidden CSRF input for every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Value the user typed before a failed submit (or the default). */
function old(string $field, mixed $default = ''): string
{
    $old = Session::get('_old_input', []);
    $value = $old[$field] ?? $default;
    return is_scalar($value) || $value === null ? (string) $value : '';
}

/** Validation message for one field, if any. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>' : '';
}

/** Display ids: 7 -> BUG-007, PROJ-007, USER-007. */
function display_id(string $prefix, int $id): string
{
    return sprintf('%s-%03d', $prefix, $id);
}

/** Stroke icon (Lucide-style, same set as Phase I). */
function icon(string $name, int $size = 18, string $class = ''): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'bug' => '<path d="M8 2l1.9 1.9M14.1 3.9L16 2M9 7.1v-1a3 3 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6z"/><path d="M12 20v-9M6.5 9C4.6 8.8 3 7.1 3 5M6 13H2M3 21c0-2.1 1.7-3.9 3.8-4M21 5c0 2.1-1.6 3.8-3.5 4M22 13h-4M17.2 17c2.1.1 3.8 1.9 3.8 4"/>',
        'plus-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.7-.9L9.6 3.9A2 2 0 0 0 7.9 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'settings' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
        'chevrons-left' => '<path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M9.9 9.9a3 3 0 1 0 4.2 4.2M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.7 2.7M6.6 6.6A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M2 2l20 20"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'alert' => '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a2 2 0 0 0 3.4 0"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 6L2 7"/>',
        'arrow-up' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'arrow-down' => '<path d="M12 5v14M19 12l-7 7-7-7"/>',
        'arrow-up-down' => '<path d="M7 15l5 5 5-5M7 9l5-5 5 5"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>',
        'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M16 11l2 2 4-4"/>',
        'user-x' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M17 8l5 5M22 8l-5 5"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
        'layers' => '<path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'paperclip' => '<path d="M21.4 11.1l-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/>',
        'trash' => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/>',
    ];
    $svg = $paths[$name] ?? $paths['info'];
    return sprintf(
        '<svg class="icon %s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
        e($class), $size, $size, $svg
    );
}

/** Coloured badge; the colour comes from the text (FR-6.8, NFR-4). */
function badge(string $text): string
{
    $variants = [
        'Active' => 'success', 'Inactive' => 'neutral', 'On Hold' => 'warning', 'Completed' => 'info',
        'Open' => 'info', 'In Progress' => 'warning', 'Resolved' => 'success', 'Closed' => 'neutral', 'Reopened' => 'danger',
        'Low' => 'neutral', 'Medium' => 'info', 'High' => 'warning', 'Critical' => 'danger',
    ];
    $variant = $variants[$text] ?? 'neutral';
    return '<span class="badge badge--' . $variant . '"><span class="badge__dot" aria-hidden="true"></span>' . e($text) . '</span>';
}

function role_badge(string $role): string
{
    $classes = ['Admin' => 'role--admin', 'Project Manager' => 'role--pm', 'Tester' => 'role--tester', 'Developer' => 'role--developer'];
    return '<span class="role-badge ' . ($classes[$role] ?? '') . '">' . e($role) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$parts) {
        return '?';
    }
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/** Circle with initials; colour is stable per user id. $size: sm | md | lg */
function avatar(?int $userId, ?string $name, string $size = 'md'): string
{
    if ($userId === null || $name === null) {
        return '<span class="avatar avatar--' . $size . ' avatar--empty" aria-hidden="true">?</span>';
    }
    $colors = ['#d7141a', '#0e9f6e', '#d97706', '#db2777', '#0891b2', '#7c3aed', '#dc2626', '#4b5563'];
    $color = $colors[$userId % count($colors)];
    return '<span class="avatar avatar--' . $size . '" style="--avatar-bg:' . $color . '" title="' . e($name)
        . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

/** Date in the signed-in user's chosen format (FR-10.3): medium | dmy | iso. */
function format_date(?string $value, bool $withTime = false): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '—';
    }
    $format = match (Auth::preference('date_format', 'medium')) {
        'dmy' => 'd/m/Y',
        'iso' => 'Y-m-d',
        default => 'M j, Y',
    };
    return date($withTime ? $format . ', H:i' : $format, $ts);
}

/** "just now", "5 min ago", "3 days ago"; falls back to format_date() after 30 days. */
function time_ago(?string $value): string
{
    $ts = $value ? strtotime($value) : false;
    if ($ts === false) {
        return '—';
    }
    $seconds = time() - $ts;
    return match (true) {
        $seconds < 60 => 'just now',
        $seconds < 3600 => round($seconds / 60) . ' min ago',
        $seconds < 86400 => ($h = (int) round($seconds / 3600)) . ' hr' . ($h === 1 ? '' : 's') . ' ago',
        $seconds < 30 * 86400 => ($d = (int) round($seconds / 86400)) . ' day' . ($d === 1 ? '' : 's') . ' ago',
        default => format_date($value),
    };
}

/** Empty-state block for lists and tables (same markup as Phase I). */
function empty_state(string $title, string $message = '', string $iconName = 'inbox'): string
{
    return '<div class="empty-state">' . icon($iconName, 28) . '<p class="empty-state__title">' . e($title) . '</p>'
        . ($message !== '' ? '<p class="empty-state__text">' . e($message) . '</p>' : '') . '</div>';
}

/** Human file size: 1536 -> "1.5 KB". */
function format_size(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 1) . ' MB';
}

/** "1 comment", "3 comments" */
function plural(int $count, string $word): string
{
    return $count . ' ' . $word . ($count === 1 ? '' : 's');
}

/** "45 minutes", "5 hours", "3 days" (Phase I humanDuration). */
function human_duration(string $from, ?string $to = null): string
{
    $minutes = max(0, (int) round(((($to !== null ? strtotime($to) : time()) ?: time()) - (strtotime($from) ?: time())) / 60));
    if ($minutes < 60) {
        return plural($minutes, 'minute');
    }
    $hours = (int) round($minutes / 60);
    return $hours < 48 ? plural($hours, 'hour') : plural((int) round($hours / 24), 'day');
}

/**
 * Deadline badge for the Assignment panel (FR-5.1): "Due in 3 days", "Due today", "Overdue by 2 days"...
 * @return array{text: string, variant: string}|null
 */
function deadline_status(App\Models\Bug $bug, ?string $finishedAt): ?array
{
    if ($bug->deadline === null) {
        return null;
    }
    $due = new DateTimeImmutable($bug->deadline);
    if (!$bug->isOpen()) {
        $end = new DateTimeImmutable(substr($finishedAt ?? (string) $bug->updatedAt, 0, 10));
        $late = (int) $due->diff($end)->format('%r%a');
        return $late > 0
            ? ['text' => 'Finished ' . plural($late, 'day') . ' late', 'variant' => 'warning']
            : ['text' => 'Finished on time', 'variant' => 'success'];
    }
    $left = (int) (new DateTimeImmutable('today'))->diff($due)->format('%r%a');
    return match (true) {
        $left < 0   => ['text' => 'Overdue by ' . plural(-$left, 'day'), 'variant' => 'danger'],
        $left === 0 => ['text' => 'Due today', 'variant' => 'warning'],
        $left === 1 => ['text' => 'Due tomorrow', 'variant' => 'warning'],
        default     => ['text' => 'Due in ' . plural($left, 'day'), 'variant' => $left <= 3 ? 'warning' : 'neutral'],
    };
}

/** Badge with an explicit colour (used by deadline badges). */
function badge_variant(string $text, string $variant): string
{
    return '<span class="badge badge--' . e($variant) . '"><span class="badge__dot" aria-hidden="true"></span>' . e($text) . '</span>';
}

/** <time> showing "3 days ago", with the full date on hover (Phase I timeHTML). */
function time_html(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    return '<time datetime="' . e($value) . '" title="' . e(format_date($value, true)) . '">' . e(time_ago($value)) . '</time>';
}
