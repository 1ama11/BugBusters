<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use App\Models\Bug;
use App\Models\User;
use App\Repositories\Contracts\AttachmentRepositoryInterface;

/**
 * Safe file uploads (FR-4.4, FR-4.5, NFR-11):
 *   - size limit from System settings
 *   - extension AND real content type (finfo) must both be on the whitelist
 *   - stored under a random name in storage/uploads/, OUTSIDE the public web folder
 *   - only served through AttachmentController, after a permission check
 * SVG is deliberately not allowed: it can contain JavaScript.
 * Owner: Abdelrahman Omar Mohamed.
 */
final class AttachmentService
{
    /** extension => MIME types finfo may report for it */
    public const ALLOWED = [
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'log'  => ['text/plain'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv'],
        'json' => ['application/json', 'text/plain'],
        'xml'  => ['text/xml', 'application/xml'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
        'doc'  => ['application/msword', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls'  => ['application/vnd.ms-excel', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    ];

    /** Images the browser may show inline in the preview window. */
    public const INLINE_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/bmp'];

    public function __construct(
        private readonly AttachmentRepositoryInterface $attachments,
        private readonly string $uploadDir,
        private readonly int $maxBytes,
    ) {
    }

    /**
     * Check one uploaded file. Returns null when it is acceptable, otherwise a message naming the file.
     * Public so it can be unit-tested with ordinary files.
     */
    public function check(string $originalName, string $path, int $size, int $error = UPLOAD_ERR_OK): ?string
    {
        $name = basename($originalName);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > $this->maxBytes) {
            return sprintf('"%s" was skipped: it is larger than %d MB.', $name, intdiv($this->maxBytes, 1048576));
        }
        if ($error !== UPLOAD_ERR_OK || $size === 0 || !is_file($path)) {
            return sprintf('"%s" could not be uploaded.', $name);
        }
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = $this->detectMime($path);
        if (!isset(self::ALLOWED[$extension]) || !in_array($mime, self::ALLOWED[$extension], true)) {
            return sprintf('"%s" was skipped: this file type is not allowed.', $name);
        }
        return null;
    }

    /**
     * Save the files of one upload request.
     * @param list<array{name: string, tmp_name: string, size: int, error: int}> $files
     * @return array{saved: int, errors: list<string>}
     */
    public function store(Bug $bug, User $uploader, array $files): array
    {
        $saved = 0;
        $errors = [];
        foreach ($files as $file) {
            $error = $this->check($file['name'], $file['tmp_name'], (int) $file['size'], (int) $file['error']);
            if ($error !== null) {
                $errors[] = $error;
                continue;
            }
            $storedName = $this->randomName();
            if (!move_uploaded_file($file['tmp_name'], $this->uploadDir . '/' . $storedName)) {
                $errors[] = sprintf('"%s" could not be saved.', basename($file['name']));
                continue;
            }
            $this->attachments->create([
                'bug_id'        => $bug->id,
                'uploaded_by'   => $uploader->id,
                'original_name' => mb_substr(basename($file['name']), 0, 255),
                'stored_name'   => $storedName,
                'mime_type'     => $this->detectMime($this->uploadDir . '/' . $storedName),
                'size_bytes'    => (int) $file['size'],
            ]);
            $saved++;
        }
        return ['saved' => $saved, 'errors' => $errors];
    }

    public function delete(Attachment $attachment): void
    {
        $this->attachments->delete($attachment->id);
        $this->removeFile($attachment->storedName);
    }

    /**
     * Delete a bug together with its files. The database rows go first (attachments by ON DELETE
     * CASCADE); the files are removed only after that succeeded, so a failed delete loses nothing.
     */
    public function deleteBugWithFiles(Bug $bug, callable $deleteBug): void
    {
        $attachments = $this->attachments->forBug($bug->id);
        $deleteBug($bug);
        foreach ($attachments as $attachment) {
            $this->removeFile($attachment->storedName);
        }
    }

    public function path(Attachment $attachment): string
    {
        return $this->uploadDir . '/' . basename($attachment->storedName);
    }

    /**
     * $_FILES['files'] for <input name="files[]" multiple> is "sideways" (one array per property).
     * This turns it into one array per file.
     * @return list<array{name: string, tmp_name: string, size: int, error: int}>
     */
    public static function normalizeFiles(?array $input): array
    {
        if ($input === null || !isset($input['name'])) {
            return [];
        }
        if (!is_array($input['name'])) {
            return [$input];
        }
        $files = [];
        foreach (array_keys($input['name']) as $i) {
            if (($input['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => (string) $input['name'][$i], 'tmp_name' => (string) $input['tmp_name'][$i],
                'size' => (int) $input['size'][$i], 'error' => (int) $input['error'][$i],
            ];
        }
        return $files;
    }

    private function detectMime(string $path): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
    }

    /** UUID v4: random, so stored files cannot be guessed or overwrite each other. */
    private function randomName(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function removeFile(string $storedName): void
    {
        $path = $this->uploadDir . '/' . basename($storedName);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
