<?php
/**
 * User details (UR-2.3). Was the "User details" modal in Phase I.
 * @var App\Models\User $user @var int $reported @var int $assigned @var int $openAssigned @var array $projects
 */
use App\Core\View;

View::push('styles', 'admin.css');
?>
<div class="page-header">
  <div>
    <a class="btn btn--ghost btn--sm" href="<?= url('/users') ?>"><?= icon('arrow-left', 16) ?>Back to users</a>
    <h2 class="page-header__title mt-2">User details</h2>
  </div>
  <div class="page-header__actions">
    <a class="btn btn--primary" href="<?= url('/users/' . $user->id . '/edit') ?>"><?= icon('edit', 16) ?>Edit user</a>
  </div>
</div>

<section class="card">
  <div class="card__body stack">
    <div class="profile-summary">
      <?= avatar($user->id, $user->name, 'lg') ?>
      <div>
        <p class="profile-summary__name"><?= e($user->name) ?></p>
        <p class="text-muted"><?= e($user->jobTitle ?: 'No job title') ?></p>
        <div class="row mt-2"><?= role_badge($user->role) ?> <?= badge($user->status) ?></div>
      </div>
    </div>

    <div class="mini-stats">
      <div class="mini-stat"><span class="mini-stat__value"><?= $reported ?></span><span class="mini-stat__label">Bugs reported</span></div>
      <div class="mini-stat"><span class="mini-stat__value"><?= $assigned ?></span><span class="mini-stat__label">Bugs assigned</span></div>
      <div class="mini-stat"><span class="mini-stat__value"><?= $openAssigned ?></span><span class="mini-stat__label">Still open</span></div>
    </div>

    <dl class="detail-list">
      <dt>User ID</dt><dd class="mono"><?= e($user->displayId()) ?></dd>
      <dt>Email</dt><dd><?= e($user->email) ?></dd>
      <dt>Registered</dt><dd><?= e(format_date($user->createdAt, true)) ?></dd>
      <dt>Last active</dt><dd><?= $user->lastLoginAt ? e(format_date($user->lastLoginAt, true)) : 'Never signed in' ?></dd>
      <dt>Projects</dt>
      <dd>
        <?php if ($projects): ?>
          <div class="chip-list">
            <?php foreach ($projects as $p): ?><span class="chip"><?= e($p->name) ?><?= $p->managerId === $user->id ? ' · Manager' : '' ?></span><?php endforeach; ?>
          </div>
        <?php else: ?><span class="text-muted">Not on any project</span><?php endif; ?>
      </dd>
    </dl>

    <?php if ($user->id !== $currentUser->id): ?>
    <form method="post" action="<?= url('/users/' . $user->id . '/delete') ?>" data-danger
          data-confirm="This permanently deletes the account. Accounts with bugs, comments or projects can't be deleted; deactivate them instead."
          data-confirm-title="Delete <?= e($user->name) ?>?" data-confirm-button="Delete user">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash', 16) ?>Delete user</button>
    </form>
    <?php endif; ?>
  </div>
</section>
