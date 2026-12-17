<?php
/**
 * User Management (FR-2.6 to FR-2.8, FR-2.12). Ported from Phase I pages/users.html + js/users.js.
 * Filtering and sorting now happen in SQL; the form submits by itself when a filter changes.
 * @var list<App\Models\User> $users @var array $stats @var array $filters @var string $sort @var string $direction
 */
use App\Core\View;
use App\Models\User;

View::push('styles', 'admin.css');

$filtered = $filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '';
/** Column header that sorts by $column; clicking again flips the direction (FR-2.7). */
$sortHeader = function (string $column, string $label, string $class = '') use ($filters, $sort, $direction): string {
    $active = $sort === $column;
    $next = $active && $direction === 'asc' ? 'desc' : 'asc';
    $href = url('/users', array_filter($filters) + ['sort' => $column, 'dir' => $next]);
    $aria = $active ? ' aria-sort="' . ($direction === 'asc' ? 'ascending' : 'descending') . '"' : '';
    $iconName = $active ? ($direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down';
    return '<th scope="col" class="' . $class . '"' . $aria . '><a class="sort-btn" href="' . e($href) . '">' . e($label) . icon($iconName, 14) . '</a></th>';
};
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">User Management</h2>
    <p class="page-header__subtitle">Manage accounts, roles and access for everyone in the workspace.</p>
  </div>
  <span class="badge badge--primary"><span class="badge__dot"></span>Admin only</span>
</div>

<section class="stats-grid" aria-label="User statistics">
  <article class="card stat-card"><p class="stat-card__label"><?= icon('users', 16) ?>Total users</p><p class="stat-card__value"><?= $stats['total'] ?></p></article>
  <article class="card stat-card"><p class="stat-card__label"><?= icon('user-check', 16) ?>Active</p><p class="stat-card__value"><?= $stats['active'] ?></p></article>
  <article class="card stat-card"><p class="stat-card__label"><?= icon('user-x', 16) ?>Inactive</p><p class="stat-card__value"><?= $stats['inactive'] ?></p></article>
  <article class="card stat-card"><p class="stat-card__label"><?= icon('shield', 16) ?>Administrators</p><p class="stat-card__value"><?= $stats['admins'] ?></p></article>
</section>

<section class="card" aria-labelledby="users-table-title">
  <h3 class="sr-only" id="users-table-title">All users</h3>

  <form class="toolbar" method="get" action="<?= url('/users') ?>" data-auto-submit role="search">
    <div class="toolbar__search input-group">
      <span class="input-group__icon"><?= icon('search', 16) ?></span>
      <label class="sr-only" for="user-search">Search users</label>
      <input class="input" type="search" id="user-search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by name or email…" autocomplete="off">
    </div>
    <div class="toolbar__filters">
      <label class="sr-only" for="role-filter">Filter by role</label>
      <select class="select" id="role-filter" name="role">
        <option value="">All roles</option>
        <?php foreach (User::ROLES as $role): ?><option value="<?= e($role) ?>"<?= $filters['role'] === $role ? ' selected' : '' ?>><?= e($role) ?></option><?php endforeach; ?>
      </select>
      <label class="sr-only" for="status-filter">Filter by status</label>
      <select class="select" id="status-filter" name="status">
        <option value="">All statuses</option>
        <?php foreach (User::STATUSES as $status): ?><option value="<?= e($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?>
      </select>
      <input type="hidden" name="sort" value="<?= e($sort) ?>"><input type="hidden" name="dir" value="<?= e($direction) ?>">
      <noscript><button type="submit" class="btn btn--secondary btn--sm">Apply</button></noscript>
      <?php if ($filtered): ?><a class="btn btn--ghost btn--sm" href="<?= url('/users') ?>">Clear filters</a><?php endif; ?>
    </div>
    <p class="toolbar__meta" aria-live="polite"><?= $filtered ? 'Showing ' . count($users) . ' of ' . $stats['total'] . ' users' : $stats['total'] . ' users' ?></p>
  </form>

  <?php if (!$users): ?>
    <?= empty_state('No users match your filters', 'Try a different search term or clear the filters.', 'search') ?>
  <?php else: ?>
  <div class="table-wrapper">
    <table class="table users-table">
      <thead>
        <tr>
          <?= $sortHeader('name', 'User') ?>
          <?= $sortHeader('role', 'Role') ?>
          <?= $sortHeader('status', 'Status') ?>
          <?= $sortHeader('created_at', 'Registered') ?>
          <?= $sortHeader('last_login_at', 'Last active', 'col-hide-md') ?>
          <th scope="col" class="col-actions"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $user):
          $isSelf = $user->id === $currentUser->id;
          $active = $user->isActive(); ?>
        <tr class="<?= $active ? '' : 'row-inactive' ?>">
          <td>
            <div class="user-cell">
              <?= avatar($user->id, $user->name) ?>
              <div class="user-cell__text">
                <span class="user-cell__name"><?= e($user->name) ?><?= $isSelf ? ' <span class="you-tag">You</span>' : '' ?></span>
                <span class="user-cell__meta"><?= e($user->email) ?></span>
              </div>
            </div>
          </td>
          <td><?= role_badge($user->role) ?></td>
          <td><?= badge($user->status) ?></td>
          <td class="text-muted"><?= e(format_date($user->createdAt)) ?></td>
          <td class="text-muted col-hide-md"><?= $user->lastLoginAt ? e(time_ago($user->lastLoginAt)) : 'Never' ?></td>
          <td class="col-actions">
            <div class="row-actions">
              <a class="icon-btn icon-btn--sm" href="<?= url('/users/' . $user->id) ?>" aria-label="View <?= e($user->name) ?>" title="View details"><?= icon('eye', 16) ?></a>
              <a class="icon-btn icon-btn--sm" href="<?= url('/users/' . $user->id . '/edit') ?>" aria-label="Edit <?= e($user->name) ?>" title="Edit user"><?= icon('edit', 16) ?></a>
              <?php if (!$isSelf): ?>
              <form class="inline-form" method="post" action="<?= url('/users/' . $user->id . '/status') ?>"
                    data-confirm="<?= e($active ? "They will be signed out and won't be able to sign in until an admin reactivates the account. Their bugs and history are kept." : 'They will be able to sign in and use the workspace again.') ?>"
                    data-confirm-title="<?= e(($active ? 'Deactivate ' : 'Activate ') . $user->name . '?') ?>"
                    data-confirm-button="<?= $active ? 'Deactivate' : 'Activate' ?>"<?= $active ? ' data-danger' : '' ?>>
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--sm <?= $active ? 'btn--ghost' : 'btn--secondary' ?>"><?= $active ? 'Deactivate' : 'Activate' ?></button>
              </form>
              <?php else: ?>
              <button type="button" class="btn btn--sm btn--ghost" disabled title="You can't deactivate your own account">Deactivate</button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
