<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface SettingsRepositoryInterface
{
    /** Defaults from SRS Table 11, used when a key is missing in the database. */
    public const DEFAULTS = [
        'app_name'              => 'BugTrack',
        'session_timeout_hours' => '0',
        'default_bug_priority'  => 'Medium',
        'default_bug_severity'  => 'Medium',
        'max_attachment_mb'     => '5',
        'allow_registration'    => '1',
    ];

    /** @return array<string, string> */
    public function all(): array;

    /** @param array<string, string> $values */
    public function save(array $values): void;
}
