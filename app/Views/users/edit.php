<?php
/**
 * Edit user (FR-2.9 to FR-2.12). Was the "Edit user" modal in Phase I.
 * @var App\Models\User $user @var bool $isSelf @var array $errors
 */
use App\Core\View;
use App\Models\User;

View::push('styles', 'admin.css');
$value = fn (string $field, ?string $current) => old($field, (string) $current);
$fieldClass = fn (string $name) => 'field' . (isset($errors[$name]) ? ' has-error' : '');
?>
<div class="page-header">
  <div>
    <a class="btn btn--ghost btn--sm" href="<?= url('/users') ?>"><?= icon('arrow-left', 16) ?>Back to users</a>
    <h2 class="page-header__title mt-2">Edit user</h2>
    <p class="page-header__subtitle"><?= e($user->displayId()) ?> · joined <?= e(format_date($user->createdAt)) ?></p>
  </div>
</div>

<section class="card form-card">
  <form class="card__body form-grid" method="post" action="<?= url('/users/' . $user->id . '/update') ?>" novalidate
        data-confirm="Changing the role or status changes what this person can access." data-confirm-title="Save changes to <?= e($user->name) ?>?" data-confirm-button="Apply changes">
    <?= csrf_field() ?>
    <?php if ($isSelf): ?>
      <div class="alert alert--info"><?= icon('info', 18) ?><span>You can't change your own role or status. Ask another admin if needed.</span></div>
    <?php endif; ?>

    <div class="<?= $fieldClass('name') ?>">
      <label class="field__label" for="edit-name">Full name<span class="required" aria-hidden="true">*</span></label>
      <input class="input" type="text" id="edit-name" name="name" value="<?= e($value('name', $user->name)) ?>" maxlength="60" required>
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="field">
      <label class="field__label" for="edit-email">Email</label>
      <input class="input" type="email" id="edit-email" value="<?= e($user->email) ?>" readonly>
      <p class="field__hint">Email is the login identifier and can't be changed.</p>
    </div>
    <div class="form-row">
      <div class="<?= $fieldClass('role') ?>">
        <label class="field__label" for="edit-role">Role</label>
        <select class="select" id="edit-role" name="role"<?= $isSelf ? ' disabled' : '' ?>>
          <?php foreach (User::ROLES as $role): ?><option value="<?= e($role) ?>"<?= $value('role', $user->role) === $role ? ' selected' : '' ?>><?= e($role) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'role') ?>
      </div>
      <div class="<?= $fieldClass('status') ?>">
        <label class="field__label" for="edit-status">Account status</label>
        <select class="select" id="edit-status" name="status"<?= $isSelf ? ' disabled' : '' ?>>
          <?php foreach (User::STATUSES as $status): ?><option value="<?= e($status) ?>"<?= $value('status', $user->status) === $status ? ' selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'status') ?>
      </div>
    </div>
    <div class="<?= $fieldClass('job_title') ?>">
      <label class="field__label" for="edit-title">Job title</label>
      <input class="input" type="text" id="edit-title" name="job_title" value="<?= e($value('job_title', $user->jobTitle)) ?>" maxlength="60" placeholder="e.g. QA Engineer">
      <?= field_error($errors, 'job_title') ?>
    </div>
    <div class="row row--between">
      <a class="btn btn--secondary" href="<?= url('/users') ?>">Cancel</a>
      <button type="submit" class="btn btn--primary">Save changes</button>
    </div>
  </form>
</section>
