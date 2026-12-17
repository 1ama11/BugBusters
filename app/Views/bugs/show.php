<?php
/**
 * Bug details (UR-4 to UR-7, FR-4.3 to FR-7.6). Ported from Abdelrahman's Phase I pages/bug-details.html
 * and the render functions of js/bug-details.js; the HTML is now built here on the server.
 * Every button is a real form, so the page works without JavaScript; bug-details.js only adds the
 * confirmation dialog, drag & drop / paste uploads and the image preview.
 *
 * @var App\Models\Bug $bug @var ?App\Models\Project $project @var list<App\Models\Comment> $comments
 * @var list<App\Models\BugHistory> $history @var list<App\Models\Attachment> $attachments
 * @var array<string,string> $reachedAt @var ?string $finishedAt @var bool $canUpdate @var list<string> $transitions
 * @var bool $canAssign @var bool $canAttach @var bool $canDelete @var list<App\Models\User> $developers
 * @var int $maxUploadMb @var string $acceptTypes @var list<string> $noteRequired @var array $errors
 * @var App\Models\User $currentUser @var App\Services\PermissionService $permissions
 */
use App\Core\View;
use App\Models\Comment;
use App\Models\User;

View::push('styles', 'bug-details.css');
View::push('scripts', 'bug-details.js');

// Labels and icons of the status buttons (Phase I STATUS_ACTIONS)
$statusActions = [
    'In Progress' => ['Start progress', 'arrow-right', 'e.g. Investigating the auth service logs'],
    'Resolved'    => ['Mark as resolved', 'check-circle', 'e.g. Fixed in v2.1, added a null check'],
    'Closed'      => ['Close bug', 'lock', 'e.g. Verified on staging'],
    'Reopened'    => ['Reopen bug', 'refresh', 'What still fails? e.g. Still happens on Android 15'],
    'Open'        => ['Move back to Open', 'arrow-left', 'Why is work on this bug stopping?'],
];
$tones = ['Open' => 'info', 'In Progress' => 'warning', 'Resolved' => 'success', 'Closed' => 'neutral', 'Reopened' => 'danger'];
$bugUrl = '/bugs/' . $bug->id;
$lastComment = $comments ? $comments[array_key_last($comments)] : null;
$due = deadline_status($bug, $finishedAt);
?>
<article class="bug-page" aria-labelledby="bug-title">
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <ol class="breadcrumb__list">
      <li><a href="<?= url('/bugs') ?>">All Bugs</a></li>
      <li><?= $project ? '<a href="' . url('/projects/' . $project->id) . '">' . e($project->name) . '</a>' : '<span>No project</span>' ?></li>
      <li><span class="mono" aria-current="page"><?= e($bug->displayId()) ?></span></li>
    </ol>
  </nav>

  <!-- Header -->
  <header class="bug-header">
    <div class="bug-header__main">
      <p class="bug-header__id"><?= e($bug->displayId()) ?></p>
      <h2 class="bug-header__title" id="bug-title"><?= e($bug->title) ?></h2>
      <div class="bug-header__badges">
        <?= badge($bug->status) ?>
        <span class="bug-chip"><span class="bug-chip__label">Severity</span><?= badge($bug->severity) ?></span>
        <span class="bug-chip"><span class="bug-chip__label">Priority</span><?= badge($bug->priority) ?></span>
      </div>
      <p class="bug-header__meta">Reported by <strong><?= e($bug->reporterName ?? 'Unknown user') ?></strong>
        <?= time_html($bug->createdAt) ?> · Updated <?= time_html($bug->updatedAt) ?></p>
    </div>
    <div class="bug-header__actions">
      <a class="btn btn--secondary btn--sm" href="#comments" aria-label="Jump to comments (<?= plural(count($comments), 'comment') ?>)">
        <?= icon('message', 16) ?><span><?= count($comments) ?></span></a>
      <button type="button" class="btn btn--secondary btn--sm" data-copy-link><?= icon('link', 16) ?><span>Copy link</span></button>
      <?php if ($canUpdate): ?>
        <a class="btn btn--secondary btn--sm" href="<?= url($bugUrl . '/edit') ?>"><?= icon('edit', 16) ?><span>Edit</span></a>
      <?php endif; ?>
      <?php if ($canDelete): ?>
        <form method="post" action="<?= url($bugUrl . '/delete') ?>" class="inline-form" data-confirm="Delete <?= e($bug->displayId()) ?> with all its comments, history and attachments? This cannot be undone."
              data-confirm-title="Delete bug" data-confirm-button="Delete bug" data-danger>
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash', 16) ?><span>Delete</span></button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <!-- Progress tracker (FR-6.6) -->
  <section class="card status-track" aria-label="Status progress">
    <ol class="status-steps">
      <?php
      $steps = ['Open', 'In Progress', 'Resolved', 'Closed'];
      $reopened = $bug->status === 'Reopened';
      $currentIndex = $reopened ? 0 : (int) array_search($bug->status, $steps, true);
      foreach ($steps as $index => $step):
          $label = $index === 0 && $reopened ? 'Reopened' : $step;
          $state = $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'current' : 'todo');
          $date = $state === 'todo' ? null : ($reachedAt[$label] ?? ($index === 0 ? $bug->createdAt : null)); ?>
      <li class="status-step status-step--<?= $state ?><?= $index === 0 && $reopened ? ' status-step--reopened' : '' ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>>
        <span class="status-step__dot"><?= $state === 'done' ? icon('check', 14) : $index + 1 ?></span>
        <span class="status-step__text">
          <span class="status-step__label"><?= e($label) ?></span>
          <span class="status-step__date"><?= $date ? e(format_date($date)) : '' ?></span>
        </span>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <div class="bug-layout">
    <div class="bug-col bug-layout__main">
      <!-- Description -->
      <section class="card" aria-labelledby="desc-title">
        <div class="card__header"><h3 class="card__title" id="desc-title">Description</h3></div>
        <div class="card__body"><p class="bug-description"><?= e($bug->description) ?></p></div>
      </section>

      <!-- Attachments (FR-4.3 to FR-4.8) -->
      <section class="card attachments-card" id="attachments" aria-labelledby="attach-title">
        <div class="card__header">
          <div>
            <h3 class="card__title" id="attach-title">Attachments</h3>
            <p class="card__subtitle"><?= $attachments ? plural(count($attachments), 'file') . ' attached' : 'Screenshots, logs and other files' ?></p>
          </div>
        </div>
        <div class="card__body">
          <?php if ($attachments): ?>
          <ul class="attach-grid" role="list">
            <?php foreach ($attachments as $file):
                $fileUrl = url('/attachments/' . $file->id);
                $name = $file->originalName;
                $canRemove = $canUpdate || $permissions->can($currentUser, 'attachments.delete', $file); ?>
            <li class="attach-item">
              <?php if ($file->isImage()): ?>
                <button type="button" class="attach-item__thumb" data-preview="<?= e($fileUrl) ?>" data-preview-name="<?= e($name) ?>"
                        data-preview-meta="<?= e(format_size($file->sizeBytes) . ' · ' . ($file->uploaderName ?? 'Unknown')) ?>" aria-label="Preview <?= e($name) ?>">
                  <img src="<?= e($fileUrl) ?>" alt="" loading="lazy">
                </button>
              <?php else: ?>
                <div class="attach-item__thumb attach-item__thumb--file"><?= icon('file', 28) ?>
                  <span class="attach-item__ext"><?= e(strtoupper(substr(pathinfo($name, PATHINFO_EXTENSION) ?: 'file', 0, 4))) ?></span></div>
              <?php endif; ?>
              <div class="attach-item__info">
                <p class="attach-item__name" title="<?= e($name) ?>"><?= e($name) ?></p>
                <p class="attach-item__meta"><?= e(format_size($file->sizeBytes)) ?> · <?= e($file->uploaderName ?? 'Unknown') ?> · <?= time_html($file->createdAt) ?></p>
              </div>
              <div class="attach-item__actions">
                <a class="icon-btn icon-btn--sm" href="<?= e($fileUrl) ?>?download=1" title="Download" aria-label="Download <?= e($name) ?>"><?= icon('download', 16) ?></a>
                <?php if ($canRemove): ?>
                <form method="post" action="<?= url('/attachments/' . $file->id . '/delete') ?>" class="inline-form"
                      data-confirm="Remove &quot;<?= e($name) ?>&quot; from this bug?" data-confirm-title="Remove file" data-confirm-button="Remove" data-danger>
                  <?= csrf_field() ?>
                  <button type="submit" class="icon-btn icon-btn--sm icon-btn--danger" title="Remove" aria-label="Remove <?= e($name) ?>"><?= icon('trash', 16) ?></button>
                </form>
                <?php endif; ?>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php elseif (!$canAttach): ?>
            <?= empty_state('No attachments', 'No screenshots or files were added to this bug.', 'paperclip') ?>
          <?php endif; ?>

          <?php if ($canAttach): ?>
          <form class="attach-form" id="attach-form" method="post" action="<?= url($bugUrl . '/attachments') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="dropzone" id="dropzone">
              <span class="dropzone__icon"><?= icon('upload', 22) ?></span>
              <div class="dropzone__text">
                <p>Drag &amp; drop screenshots or files here, or
                  <label class="link-btn" for="attach-input">browse</label></p>
                <p class="text-xs text-subtle">Images, PDFs, logs… up to <?= $maxUploadMb ?> MB each. You can also paste a screenshot with Ctrl + V.</p>
              </div>
              <input type="file" id="attach-input" name="files[]" multiple accept="<?= e($acceptTypes) ?>" class="sr-only" data-max-mb="<?= $maxUploadMb ?>">
            </div>
            <noscript><button type="submit" class="btn btn--secondary btn--sm">Upload selected files</button></noscript>
          </form>
          <?php endif; ?>
        </div>
      </section>

      <!-- Status history timeline (FR-6.7) -->
      <section class="card" id="history" aria-labelledby="history-title">
        <div class="card__header">
          <div>
            <h3 class="card__title" id="history-title">Status history</h3>
            <p class="card__subtitle"><?= plural(count($history), 'event') ?>
              <?php if ($bug->createdAt): ?>
                · <?= $bug->isOpen() ? 'open for ' . human_duration($bug->createdAt) : e(strtolower($bug->status)) . ' after ' . human_duration($bug->createdAt, $finishedAt ?? $bug->updatedAt) ?>
              <?php endif; ?></p>
          </div>
        </div>
        <div class="card__body">
          <?php if (!$history): ?>
            <?= empty_state('No history yet', 'Status changes and assignments will appear here.', 'layers') ?>
          <?php else: ?>
          <ol class="timeline">
            <?php foreach ($history as $entry):
                $who = '<strong>' . e($entry->changedByName ?? 'Someone') . '</strong>';
                $arrow = icon('arrow-right', 12, 'timeline__arrow');
                $strong = static fn (?string $v) => '<strong>' . e($v) . '</strong>';
                $dateStrong = static fn (?string $v) => '<strong>' . e(format_date($v)) . '</strong>';
                [$text, $tone, $iconName] = match ($entry->field) {
                    'created' => ["$who reported this bug", 'info', 'bug'],
                    'status' => ["$who changed the status " . ($entry->oldValue ? badge($entry->oldValue) : '') . " $arrow " . badge((string) $entry->newValue),
                                 $tones[$entry->newValue] ?? 'neutral', $statusActions[$entry->newValue][1] ?? 'refresh'],
                    'assigned_to' => [match (true) {
                        $entry->oldValue === null => "$who assigned this bug to " . $strong($entry->newValue),
                        $entry->newValue === null => "$who unassigned " . $strong($entry->oldValue),
                        default => "$who reassigned this bug from " . $strong($entry->oldValue) . ' to ' . $strong($entry->newValue),
                    }, 'primary', 'user-check'],
                    'priority', 'severity' => ["$who changed the {$entry->field} " . ($entry->oldValue ? badge($entry->oldValue) : '') . " $arrow " . badge((string) $entry->newValue),
                                               'warning', 'arrow-up-down'],
                    'deadline' => [match (true) {
                        $entry->oldValue === null => "$who set the deadline to " . $dateStrong($entry->newValue),
                        $entry->newValue === null => "$who removed the deadline",
                        default => "$who moved the deadline from " . $dateStrong($entry->oldValue) . ' to ' . $dateStrong($entry->newValue),
                    }, 'neutral', 'calendar'],
                    default => ["$who updated this bug", 'neutral', 'edit'],
                };
                $showNote = $entry->note !== null && $entry->note !== '' && !($entry->field === 'created' && $entry->note === 'Bug reported'); ?>
            <li class="timeline__item">
              <span class="timeline__marker tone--<?= $tone ?>"><?= icon($iconName, 15) ?></span>
              <div class="timeline__content">
                <p class="timeline__text"><?= $text /* every value inside was escaped above */ ?></p>
                <p class="timeline__time"><?= e(format_date($entry->createdAt, true)) ?> · <?= e(time_ago($entry->createdAt)) ?></p>
                <?php if ($showNote): ?><p class="timeline__note"><?= e($entry->note) ?></p><?php endif; ?>
              </div>
            </li>
            <?php endforeach; ?>
          </ol>
          <?php endif; ?>
        </div>
      </section>

      <!-- Comments & discussion (FR-7.1 to FR-7.6) -->
      <section class="card" id="comments" aria-labelledby="comments-title">
        <div class="card__header">
          <div>
            <h3 class="card__title" id="comments-title">Comments &amp; discussion</h3>
            <p class="card__subtitle"><?= $lastComment ? plural(count($comments), 'comment') . ' · last ' . time_html($lastComment->createdAt) : 'No comments yet' ?></p>
          </div>
        </div>
        <div class="card__body">
          <ul class="comment-list" role="list">
            <?php if (!$comments): ?>
              <li><?= empty_state('Start the discussion', 'Ask a question, share what you found or post an update for the team.', 'inbox') ?></li>
            <?php endif; ?>
            <?php foreach ($comments as $comment):
                $mine = $comment->userId === $currentUser->id;
                $tags = array_filter([$comment->userId === $bug->reportedBy ? 'Reporter' : null, $comment->userId === $bug->assignedTo ? 'Assignee' : null]);
                $canManage = $permissions->can($currentUser, 'comments.manage', $comment); ?>
            <li class="comment<?= $mine ? ' comment--mine' : '' ?>" id="comment-<?= $comment->id ?>">
              <?= avatar($comment->userId, $comment->authorName) ?>
              <div class="comment__bubble">
                <div class="comment__header">
                  <span class="comment__author"><?= e($comment->authorName ?? 'Deleted user') ?><?= $mine ? ' <span class="text-subtle">(you)</span>' : '' ?></span>
                  <?= $comment->authorRole ? role_badge($comment->authorRole) : '' ?>
                  <?php foreach ($tags as $tag): ?><span class="comment__tag"><?= $tag ?></span><?php endforeach; ?>
                  <span class="comment__time"><?= time_html($comment->createdAt) ?><?= $comment->wasEdited() ? ' · edited' : '' ?></span>
                </div>
                <p class="comment__text"><?= e($comment->body) ?></p>
                <?php if ($canManage): ?>
                <div class="comment__actions">
                  <details class="comment__edit">
                    <summary class="link-btn text-xs">Edit</summary>
                    <form method="post" action="<?= url('/comments/' . $comment->id . '/update') ?>" class="comment-edit-form">
                      <?= csrf_field() ?>
                      <label class="sr-only" for="edit-<?= $comment->id ?>">Edit comment</label>
                      <textarea class="textarea" id="edit-<?= $comment->id ?>" name="body" rows="3" maxlength="<?= Comment::MAX_LENGTH ?>" required><?= e($comment->body) ?></textarea>
                      <button type="submit" class="btn btn--primary btn--sm">Save</button>
                    </form>
                  </details>
                  <form method="post" action="<?= url('/comments/' . $comment->id . '/delete') ?>" class="inline-form"
                        data-confirm="Delete this comment?" data-confirm-title="Delete comment" data-confirm-button="Delete" data-danger>
                    <?= csrf_field() ?>
                    <button type="submit" class="link-btn text-xs text-danger">Delete</button>
                  </form>
                </div>
                <?php endif; ?>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>

          <?php if ($permissions->can($currentUser, 'comments.create')): ?>
          <form class="comment-form" id="comment-form" method="post" action="<?= url($bugUrl . '/comments') ?>" novalidate>
            <?= csrf_field() ?>
            <span class="comment-form__avatar"><?= avatar($currentUser->id, $currentUser->name) ?></span>
            <div class="field comment-form__field<?= isset($errors['body']) ? ' has-error' : '' ?>">
              <label class="sr-only" for="comment-text">Add a comment</label>
              <textarea class="textarea" id="comment-text" name="body" rows="3" maxlength="<?= Comment::MAX_LENGTH ?>" required
                        placeholder="Ask a question, share what you found, or post an update…"<?= isset($errors['body']) ? ' aria-invalid="true" aria-describedby="body-error"' : '' ?>><?= e(old('body')) ?></textarea>
              <?= field_error($errors, 'body') ?>
              <div class="comment-form__footer">
                <span class="text-xs text-subtle" data-counter-for="comment-text" aria-live="polite">0 / <?= Comment::MAX_LENGTH ?></span>
                <span class="text-xs text-subtle comment-form__shortcut"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> to post</span>
                <button type="submit" class="btn btn--primary btn--sm">Post comment</button>
              </div>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <aside class="bug-col bug-layout__side" aria-label="Status, assignment and details">
      <!-- Status (FR-6.1 to FR-6.5) -->
      <section class="card" aria-labelledby="status-title">
        <div class="card__header"><h3 class="card__title" id="status-title">Status</h3></div>
        <div class="card__body stack">
          <div class="status-current"><?= badge($bug->status) ?><span class="text-sm text-subtle">since <?= time_html($reachedAt[$bug->status] ?? $bug->createdAt) ?></span></div>
          <div class="status-actions">
            <?php if (!$canUpdate): ?>
              <p class="status-hint"><?= icon('lock', 14) ?><span>Only the assigned developer, the tester who reported it, or a project manager can change the status.</span></p>
            <?php elseif (!$transitions): ?>
              <p class="status-hint">No further status changes are available.</p>
            <?php else: ?>
              <!-- Without JS this form posts directly; with JS each button opens the confirmation dialog (FR-6.2) -->
              <form method="post" action="<?= url($bugUrl . '/status') ?>" class="stack-sm" id="status-buttons">
                <?= csrf_field() ?>
                <input type="hidden" name="expected_status" value="<?= e($bug->status) ?>">
                <?php foreach ($transitions as $i => $status): [$label, $iconName, $placeholder] = $statusActions[$status]; ?>
                  <button type="submit" name="status" value="<?= e($status) ?>" class="btn <?= $i === 0 ? 'btn--primary' : 'btn--secondary' ?> btn--block status-actions__btn"
                          data-status="<?= e($status) ?>" data-label="<?= e($label) ?>" data-placeholder="<?= e($placeholder) ?>"
                          data-note-required="<?= in_array($status, $noteRequired, true) ? '1' : '0' ?>">
                    <?= icon($iconName, 16) ?><span><?= e($label) ?></span>
                  </button>
                <?php endforeach; ?>
                <noscript>
                  <label class="field__label" for="status-note-inline">Note (required when reopening)</label>
                  <textarea class="textarea" id="status-note-inline" name="note" rows="2" maxlength="300"></textarea>
                </noscript>
              </form>
              <?php if ($currentUser->role === User::ROLE_DEVELOPER && in_array($bug->status, ['Open', 'In Progress', 'Resolved'], true)): ?>
                <p class="status-hint"><?= icon('info', 14) ?><span>A tester or project manager closes the bug after verifying the fix.</span></p>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- Assignment & deadline (FR-5.1 to FR-5.8) -->
      <section class="card" aria-labelledby="assign-title">
        <div class="card__header"><h3 class="card__title" id="assign-title">Assignment</h3></div>
        <div class="card__body stack">
          <div class="stack-sm">
            <div class="user-cell">
              <?= avatar($bug->assignedTo, $bug->assigneeName) ?>
              <div class="user-cell__text">
                <span class="user-cell__name"><?= e($bug->assigneeName ?? 'Unassigned') ?></span>
                <span class="user-cell__meta"><?= $bug->assigneeName ? e($bug->assigneeJobTitle ?: 'Developer') : 'No developer assigned yet' ?></span>
              </div>
            </div>
            <p class="deadline-row"><?= icon('clock', 16) ?>
              <?php if ($due): ?>
                <span>Due <strong><?= e(format_date($bug->deadline)) ?></strong></span><?= badge_variant($due['text'], $due['variant']) ?>
              <?php else: ?>
                <span>No deadline set</span>
              <?php endif; ?>
            </p>
          </div>

          <?php if (!$canAssign): ?>
            <p class="status-hint"><?= icon('lock', 14) ?><span>Only testers, project managers and admins can assign bugs.</span></p>
          <?php else:
              $selected = old('assigned_to', (string) ($bug->assignedTo ?? ''));
              $team = array_filter($developers, static fn (User $u) => $project && in_array($u->id, $project->memberIds, true));
              $others = array_filter($developers, static fn (User $u) => !in_array($u, $team, true));
              $option = static fn (User $u) => '<option value="' . $u->id . '"' . ((string) $u->id === $selected ? ' selected' : '') . '>'
                  . e($u->name) . ($u->isActive() ? '' : ' (inactive)') . '</option>'; ?>
          <form class="form-grid assign-form" method="post" action="<?= url($bugUrl . '/assign') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="field">
              <label class="field__label" for="assign-developer">Assigned developer</label>
              <select class="select" id="assign-developer" name="assigned_to"<?= isset($errors['assigned_to']) ? ' aria-invalid="true" aria-describedby="assigned_to-error"' : '' ?>>
                <option value="">Unassigned</option>
                <?php if ($team): ?><optgroup label="<?= e(($project?->name ?? 'Project') . ' team') ?>"><?= implode('', array_map($option, $team)) ?></optgroup><?php endif; ?>
                <?php if ($others): ?><optgroup label="<?= $team ? 'Other developers' : 'Developers' ?>"><?= implode('', array_map($option, $others)) ?></optgroup><?php endif; ?>
              </select>
              <?= field_error($errors, 'assigned_to') ?>
            </div>
            <div class="field">
              <label class="field__label" for="assign-deadline">Deadline</label>
              <input class="input" type="date" id="assign-deadline" name="deadline" min="<?= date('Y-m-d') ?>" value="<?= e(old('deadline', (string) $bug->deadline)) ?>"
                     <?= isset($errors['deadline']) ? ' aria-invalid="true" aria-describedby="deadline-error"' : '' ?>>
              <p class="field__hint">Leave empty for no deadline.</p>
              <?= field_error($errors, 'deadline') ?>
            </div>
            <div class="field">
              <label class="field__label" for="assign-note">Note <span class="text-subtle">(optional)</span></label>
              <input class="input" type="text" id="assign-note" name="note" maxlength="200" placeholder="e.g. Owns the login module" value="<?= e(old('note')) ?>">
              <?= field_error($errors, 'note') ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block">Save assignment</button>
          </form>
          <?php endif; ?>
        </div>
      </section>

      <!-- Details -->
      <section class="card" aria-labelledby="details-title">
        <div class="card__header"><h3 class="card__title" id="details-title">Details</h3></div>
        <div class="card__body">
          <dl class="detail-list">
            <dt>Bug ID</dt><dd class="mono"><?= e($bug->displayId()) ?></dd>
            <dt>Project</dt>
            <dd><?= $project ? '<a href="' . url('/projects/' . $project->id) . '">' . e($project->name) . '</a> <span class="mono text-subtle">' . e($project->key) . '</span>' : '—' ?></dd>
            <dt>Reported by</dt>
            <dd><span class="user-inline"><?= avatar($bug->reportedBy, $bug->reporterName, 'sm') ?><?= e($bug->reporterName ?? 'Unknown user') ?></span></dd>
            <dt>Severity</dt><dd><?= badge($bug->severity) ?></dd>
            <dt>Priority</dt><dd><?= badge($bug->priority) ?></dd>
            <dt>Created</dt><dd><?= e(format_date($bug->createdAt, true)) ?></dd>
            <dt>Last updated</dt><dd><?= e(format_date($bug->updatedAt, true)) ?></dd>
          </dl>
        </div>
      </section>
    </aside>
  </div>
</article>

<?php if ($transitions): ?>
<!-- Change status dialog (FR-6.2, FR-6.3) -->
<dialog class="modal modal--sm" id="status-modal" aria-labelledby="status-modal-title">
  <form method="post" action="<?= url($bugUrl . '/status') ?>" id="status-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="expected_status" value="<?= e($bug->status) ?>">
    <input type="hidden" name="status" id="status-target" value="">
    <div class="modal__header">
      <div>
        <h2 class="modal__title" id="status-modal-title">Change status</h2>
        <p class="modal__subtitle"><?= e($bug->displayId()) ?> · <?= e($bug->title) ?></p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Close"><?= icon('x', 18) ?></button>
    </div>
    <div class="modal__body form-grid">
      <div class="status-preview"><?= badge($bug->status) ?><?= icon('arrow-right', 16) ?><span id="status-preview-new"></span></div>
      <div class="field">
        <label class="field__label" for="status-note" id="status-note-label">Note</label>
        <textarea class="textarea" id="status-note" name="note" rows="3" maxlength="300"></textarea>
        <p class="field__hint">Shown in the status history so the team knows what happened.</p>
        <p class="field-error" id="status-note-error"></p>
      </div>
    </div>
    <div class="modal__footer">
      <button type="button" class="btn btn--secondary" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn--primary" id="status-submit">Update status</button>
    </div>
  </form>
</dialog>
<template id="status-badges"><?php foreach ($transitions as $status): ?><span data-for="<?= e($status) ?>"><?= badge($status) ?></span><?php endforeach; ?></template>
<?php endif; ?>

<!-- Screenshot preview (FR-4.7) -->
<dialog class="modal modal--lg" id="preview-modal" aria-labelledby="preview-title">
  <div class="modal__header">
    <div>
      <h2 class="modal__title preview__title" id="preview-title"></h2>
      <p class="modal__subtitle" id="preview-meta"></p>
    </div>
    <button type="button" class="icon-btn" data-close-modal aria-label="Close"><?= icon('x', 18) ?></button>
  </div>
  <div class="modal__body preview__body"><img class="preview__img" id="preview-img" alt=""></div>
  <div class="modal__footer">
    <button type="button" class="btn btn--secondary" data-close-modal>Close</button>
    <a class="btn btn--primary" id="preview-download" href="#">Download</a>
  </div>
</dialog>
