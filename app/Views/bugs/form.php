<?php
/**
 * Report Bug (UR-4.1, FR-4.1, FR-4.2, Table 9) and Edit Bug. Ported from Youssef's Phase I pages/report-bug.html.
 * The rules are checked in BugController::validateBug(); errors come back here with the old input.
 * @var ?App\Models\Bug $bug  (null when reporting) @var list<App\Models\Project> $projects
 * @var array $defaults @var array $errors
 */
use App\Core\View;
use App\Models\Bug;

View::push('styles', 'bugs.css');
$editing = $bug !== null;
$value = fn (string $field, string $current) => old($field, $current);
$current = [
    'title'       => $bug?->title ?? '',
    'description' => $bug?->description ?? '',
    'severity'    => $bug?->severity ?? ($defaults['severity'] ?? ''),
    'priority'    => $bug?->priority ?? ($defaults['priority'] ?? ''),
    'project_id'  => (string) ($bug?->projectId ?? ($defaults['project_id'] ?? '')),
];
$invalid = fn (string $field) => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '';
?>
<div class="bugs-container">
  <header class="bugs-top-nav">
    <div class="bugs-brand"><span class="bugs-brand-dot"></span><span>BugTrack</span></div>
    <nav class="bugs-nav-tabs" aria-label="Bugs">
      <a href="<?= url('/bugs') ?>" class="bugs-nav-link">Bug List</a>
      <a href="<?= url('/bugs/create') ?>" class="bugs-nav-link<?= $editing ? '' : ' active' ?>"<?= $editing ? '' : ' aria-current="page"' ?>>Report Bug</a>
    </nav>
  </header>

  <div class="bugs-page-header">
    <div>
      <h1><?= $editing ? 'Edit ' . e($bug->displayId()) : 'Report a Bug' ?></h1>
      <p><?= $editing ? 'Update the bug details. Status and assignment are changed on the bug page.' : 'Fill out the details below to log a new bug.' ?></p>
    </div>
  </div>

  <form class="report-bug-form" method="post" action="<?= url($editing ? '/bugs/' . $bug->id . '/update' : '/bugs') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="bugTitle">Bug Title <span class="required-mark">*</span></label>
      <input type="text" id="bugTitle" name="title" required maxlength="150" placeholder="Brief title of the bug"
             value="<?= e($value('title', $current['title'])) ?>"<?= $invalid('title') ?>>
      <?= field_error($errors, 'title') ?>
    </div>

    <div class="form-group">
      <label for="bugDescription">Description <span class="required-mark">*</span></label>
      <textarea id="bugDescription" name="description" required maxlength="5000" placeholder="Detailed description of the issue: steps to reproduce, expected and actual result"<?= $invalid('description') ?>><?= e($value('description', $current['description'])) ?></textarea>
      <?= field_error($errors, 'description') ?>
    </div>

    <div class="form-row">
      <?php foreach (['severity' => ['bugSeverity', 'Severity', Bug::SEVERITIES], 'priority' => ['bugPriority', 'Priority', Bug::PRIORITIES]] as $field => [$id, $label, $options]): ?>
      <div class="form-group">
        <label for="<?= $id ?>"><?= $label ?> <span class="required-mark">*</span></label>
        <select id="<?= $id ?>" name="<?= $field ?>" required<?= $invalid($field) ?>>
          <option value="">Select <?= strtolower($label) ?></option>
          <?php foreach ($options as $option): ?>
            <option value="<?= e($option) ?>"<?= $value($field, $current[$field]) === $option ? ' selected' : '' ?>><?= e($option) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, $field) ?>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="form-group">
      <label for="bugProject">Project <span class="required-mark">*</span></label>
      <select id="bugProject" name="project_id" required<?= $invalid('project_id') ?>>
        <option value="">Select project</option>
        <?php foreach ($projects as $project): ?>
          <option value="<?= $project->id ?>"<?= $value('project_id', $current['project_id']) === (string) $project->id ? ' selected' : '' ?>><?= e($project->name) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'project_id') ?>
    </div>

    <?php if (!$editing): ?>
      <p class="text-sm text-subtle">You can attach screenshots and files on the bug page right after submitting.</p>
    <?php endif; ?>

    <div class="form-actions">
      <button type="submit" class="btn-submit-bug"><?= $editing ? 'Save changes' : 'Submit Bug' ?></button>
      <a class="btn-cancel-bug" href="<?= url($editing ? '/bugs/' . $bug->id : '/bugs') ?>">Cancel</a>
    </div>
  </form>
</div>
