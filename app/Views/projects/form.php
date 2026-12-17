<?php
/**
 * New / edit project form (Table 8, FR-3.4 to FR-3.6). Was the project form modal in Phase I.
 * @var App\Models\Project|null $project @var list<App\Models\User> $managers @var list<App\Models\User> $candidates
 * @var int $openBugs @var bool $isAdmin @var array $errors
 */
use App\Core\Session;
use App\Core\View;

View::push('styles', 'admin.css');
View::push('scripts', 'projects.js');

$oldInput = Session::get('_old_input', []);
$value = fn (string $field, mixed $current) => old($field, (string) $current);
$fieldClass = fn (string $name) => 'field' . (isset($errors[$name]) ? ' has-error' : '');
// After a failed submit, show the members the user had ticked; otherwise the saved team
$selectedMembers = $oldInput ? array_map('intval', (array) ($oldInput['member_ids'] ?? [])) : ($project?->memberIds ?? []);
$managerId = (int) $value('manager_id', $project?->managerId ?? $currentUser->id);
$action = $project ? url('/projects/' . $project->id . '/update') : url('/projects');
?>
<div class="page-header">
  <div>
    <a class="btn btn--ghost btn--sm" href="<?= url($project ? '/projects/' . $project->id : '/projects') ?>"><?= icon('arrow-left', 16) ?>Back</a>
    <h2 class="page-header__title mt-2"><?= e($project ? 'Edit ' . $project->name : 'New project') ?></h2>
    <p class="page-header__subtitle"><?= $project ? e($project->displayId() . ' · last updated ' . format_date($project->updatedAt)) : 'Projects group bugs and the people who work on them.' ?></p>
  </div>
</div>

<section class="card form-card">
  <form class="card__body form-grid" id="project-form" method="post" action="<?= $action ?>" novalidate
        data-open-bugs="<?= (int) $openBugs ?>" data-original-status="<?= e($project?->status ?? '') ?>" data-new="<?= $project ? '0' : '1' ?>">
    <?= csrf_field() ?>
    <div class="form-row form-row--name">
      <div class="<?= $fieldClass('name') ?>">
        <label class="field__label" for="project-name">Project name<span class="required" aria-hidden="true">*</span></label>
        <input class="input" type="text" id="project-name" name="name" value="<?= e($value('name', $project?->name)) ?>" maxlength="60" placeholder="e.g. Customer Portal" required>
        <?= field_error($errors, 'name') ?>
      </div>
      <div class="<?= $fieldClass('project_key') ?>">
        <label class="field__label" for="project-key">Key<span class="required" aria-hidden="true">*</span></label>
        <input class="input mono" type="text" id="project-key" name="project_key" value="<?= e($value('project_key', $project?->key)) ?>" maxlength="5" placeholder="CP" required autocomplete="off">
        <p class="field__hint">2–5 letters/digits, e.g. CP</p>
        <?= field_error($errors, 'project_key') ?>
      </div>
    </div>

    <div class="<?= $fieldClass('description') ?>">
      <label class="field__label" for="project-description">Description<span class="required" aria-hidden="true">*</span></label>
      <textarea class="textarea" id="project-description" name="description" maxlength="300" placeholder="What is this project about?" required><?= e($value('description', $project?->description)) ?></textarea>
      <p class="field__hint"><span data-counter-for="project-description"></span> characters</p>
      <?= field_error($errors, 'description') ?>
    </div>

    <div class="form-row">
      <div class="<?= $fieldClass('status') ?>">
        <label class="field__label" for="project-status">Status</label>
        <select class="select" id="project-status" name="status">
          <?php foreach (App\Models\Project::STATUSES as $status): ?>
            <option value="<?= e($status) ?>"<?= $value('status', $project?->status ?? 'Active') === $status ? ' selected' : '' ?>><?= e($status) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'status') ?>
        <?php if ($openBugs > 0 && $project?->status !== 'Completed'): ?>
        <label class="check mt-2" id="confirm-complete-label">
          <input type="checkbox" name="confirm_complete" value="1" id="confirm-complete">
          <span class="text-sm">Yes, mark as Completed even though <?= $openBugs ?> <?= $openBugs === 1 ? 'bug is' : 'bugs are' ?> still open</span>
        </label>
        <?php endif; ?>
      </div>
      <div class="<?= $fieldClass('manager_id') ?>">
        <label class="field__label" for="project-manager">Project manager<span class="required" aria-hidden="true">*</span></label>
        <select class="select" id="project-manager" name="manager_id"<?= $isAdmin ? '' : ' disabled' ?>>
          <?php foreach ($managers as $m): ?>
            <option value="<?= $m->id ?>"<?= $managerId === $m->id ? ' selected' : '' ?>><?= e($m->name) ?> (<?= e($m->role) ?>)</option>
          <?php endforeach; ?>
        </select>
        <?php if (!$isAdmin): ?><p class="field__hint">Only admins can reassign the project manager.</p><?php endif; ?>
        <?= field_error($errors, 'manager_id') ?>
      </div>
    </div>

    <fieldset class="field member-picker<?= isset($errors['member_ids']) ? ' has-error' : '' ?>">
      <legend class="field__label">Team members</legend>
      <div class="member-picker__list">
        <?php foreach ($candidates as $u): ?>
        <label class="member-option">
          <input type="checkbox" name="member_ids[]" value="<?= $u->id ?>"<?= in_array($u->id, $selectedMembers, true) ? ' checked' : '' ?>>
          <?= avatar($u->id, $u->name, 'sm') ?>
          <span class="member-option__text">
            <span class="text-sm"><?= e($u->name) ?></span>
            <span class="text-xs text-subtle"><?= e($u->role) ?><?= $u->isActive() ? '' : ' · inactive' ?></span>
          </span>
        </label>
        <?php endforeach; ?>
      </div>
      <p class="field__hint">Developers and testers who work on this project.</p>
      <?= field_error($errors, 'member_ids') ?>
    </fieldset>

    <div class="row row--between">
      <a class="btn btn--secondary" href="<?= url($project ? '/projects/' . $project->id : '/projects') ?>">Cancel</a>
      <button type="submit" class="btn btn--primary"><?= $project ? 'Save changes' : 'Create project' ?></button>
    </div>
  </form>
</section>
