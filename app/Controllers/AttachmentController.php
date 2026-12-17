<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\Attachment;
use App\Services\AttachmentService;

/**
 * Attachments (Abdelrahman Omar Mohamed): FR-4.3 to FR-4.8, NFR-11.
 * Files live outside public/ (storage/uploads) under random names, so they can only be
 * reached through download(), which checks that the user is signed in.
 */
final class AttachmentController extends Controller
{
    public function store(int $id): void
    {
        $bug = $this->app->bugs()->find($id) ?? throw new HttpException(404, 'This bug does not exist.');
        $this->authorize('attachments.upload', $bug);

        $files = AttachmentService::normalizeFiles($_FILES['files'] ?? null);
        if (!$files) {
            Flash::set('warning', 'Choose at least one file to upload.');
            $this->redirect("/bugs/$id#attachments");
        }

        $result = $this->app->attachmentService()->store($bug, $this->user(), $files);
        if ($result['errors']) {
            // FR-4.5: skipped files are named in the warning
            Flash::set('warning', implode(' ', $result['errors']));
        }
        if ($result['saved'] > 0) {
            Flash::set('success', plural($result['saved'], 'file') . ' attached.');
        }
        $this->redirect("/bugs/$id#attachments");
    }

    /** Send the file. Images may be shown inline; everything else is always a download. */
    public function download(int $id): void
    {
        $attachment = $this->find($id);
        $path = $this->app->attachmentService()->path($attachment);
        if (!is_file($path)) {
            throw new HttpException(404, 'The file is missing on the server.');
        }

        $inline = in_array($attachment->mimeType, AttachmentService::INLINE_TYPES, true) && !$this->request->query('download');
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $attachment->originalName);
        header('Content-Type: ' . ($inline ? $attachment->mimeType : 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
        header('Cache-Control: private, max-age=3600');
        header(sprintf('Content-Disposition: %s; filename="%s"; filename*=UTF-8\'\'%s',
            $inline ? 'inline' : 'attachment', $fallbackName, rawurlencode($attachment->originalName)));
        readfile($path);
        exit;
    }

    /** FR-4.8: the uploader, an admin, or anyone who can update the bug. */
    public function destroy(int $id): void
    {
        $attachment = $this->find($id);
        $bug = $this->app->bugs()->find($attachment->bugId);
        if (!$this->can('attachments.delete', $attachment) && !($bug && $this->can('bugs.update', $bug))) {
            throw new HttpException(403, 'You can only remove files you uploaded, or files on bugs you can update.');
        }
        $this->app->attachmentService()->delete($attachment);
        Flash::set('success', '"' . $attachment->originalName . '" was removed.');
        $this->redirect("/bugs/{$attachment->bugId}#attachments");
    }

    private function find(int $id): Attachment
    {
        return $this->app->attachments()->find($id) ?? throw new HttpException(404, 'This file does not exist.');
    }
}
