<?php
/**
 * Dashboard (FR-2.1 to FR-2.5). Ported from Phase I pages/dashboard.html + js/dashboard.js.
 * @var App\Models\User $currentUser @var array $stats @var list<App\Models\Bug> $myBugs @var list<App\Models\Bug> $overdue
 * @var list<App\Models\BugHistory> $activity @var string $myTitle @var int $myCount @var bool $canReport
 */
use App\Core\View;

View::push('styles', 'dashboard.css');

// Same colours as the status badges (FR-6.8)
$barColors = [
    'Open' => 'var(--color-info)', 'In Progress' => 'var(--color-warning)', 'Resolved' => 'var(--color-success)',
    'Closed' => 'var(--color-neutral)', 'Reopened' => 'var(--color-danger)',
];
$bugLink = fn (int $id, string $label) => '<a href="' . url('/bugs/' . $id) . '"><strong>' . e($label) . '</strong></a>';
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">Welcome back, <?= e($currentUser->firstName()) ?></h2>
    <p class="page-header__subtitle">Overview of your projects' bugs and recent activity.</p>
  </div>
  <?php if ($canReport): ?>
  <div class="page-header__actions">
    <a class="btn btn--primary" href="<?= url('/bugs/create') ?>"><?= icon('plus', 16) ?>Report bug</a>
  </div>
  <?php endif; ?>
</div>

<section class="stats-grid" aria-label="Bug statistics">
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('bug', 16) ?>Total bugs</p>
    <p class="stat-card__value"><?= $stats['total'] ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('alert', 16) ?>Open bugs</p>
    <p class="stat-card__value"><?= $stats['open'] ?></p>
    <p class="stat-card__hint"><?= $stats['critical_open'] ? $stats['critical_open'] . ' critical' : 'No critical bugs open' ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('check-circle', 16) ?>Resolved</p>
    <p class="stat-card__value"><?= $stats['resolved'] ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('check', 16) ?>Closed</p>
    <p class="stat-card__value"><?= $stats['closed'] ?></p>
  </article>
</section>

<div class="dash-grid">
  <div class="dash-grid__main">
    <section class="card" aria-labelledby="overview-title">
      <div class="card__header"><h3 class="card__title" id="overview-title">Bug overview</h3></div>
      <div class="card__body">
        <?php if ($stats['total'] === 0): ?>
          <?= empty_state('No bugs yet', 'Reported bugs will show up here.', 'bug') ?>
        <?php else: ?>
        <ul class="status-bars" role="list">
          <?php foreach ($stats['by_status'] as $status => $row): ?>
          <li class="status-bar">
            <div class="status-bar__label">
              <span><?= e($status) ?></span>
              <span class="text-muted"><?= $row['count'] ?> <span class="text-subtle">· <?= $row['percent'] ?>%</span></span>
            </div>
            <div class="progress" role="progressbar" aria-label="<?= e($status) ?>" aria-valuenow="<?= $row['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress__bar" style="width:<?= $row['percent'] ?>%; background:<?= $barColors[$status] ?>"></div>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" aria-labelledby="my-bugs-title">
      <div class="card__header">
        <div>
          <h3 class="card__title" id="my-bugs-title"><?= e($myTitle) ?></h3>
          <p class="card__subtitle"><?= $myCount ?> open</p>
        </div>
        <a class="btn btn--ghost btn--sm" href="<?= url('/bugs') ?>">All bugs<?= icon('arrow-right', 14) ?></a>
      </div>
      <div class="card__body">
        <?php if (!$myBugs): ?>
          <?= empty_state('Nothing here', 'Open bugs that need your attention will appear here.', 'check-circle') ?>
        <?php else: ?>
          <?= View::partial('dashboard/_bug-list', ['bugs' => $myBugs]) ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" aria-labelledby="overdue-title">
      <div class="card__header">
        <div>
          <h3 class="card__title" id="overdue-title">Overdue bugs</h3>
          <p class="card__subtitle">Open bugs past their deadline (UR-5.4)</p>
        </div>
      </div>
      <div class="card__body">
        <?php if (!$overdue): ?>
          <?= empty_state('No overdue bugs', 'Every open bug is on schedule.', 'calendar') ?>
        <?php else: ?>
          <?= View::partial('dashboard/_bug-list', ['bugs' => $overdue, 'showDeadline' => true]) ?>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <section class="card" aria-labelledby="activity-title">
    <div class="card__header"><h3 class="card__title" id="activity-title">Recent activity</h3></div>
    <div class="card__body">
      <?php if (!$activity): ?>
        <?= empty_state('No activity yet') ?>
      <?php else: ?>
      <ul class="activity-list" role="list">
        <?php foreach ($activity as $entry):
            $link = $bugLink($entry->bugId, display_id('BUG', $entry->bugId));
            $text = match ($entry->field) {
                'created' => 'reported ' . $link,
                'status' => 'moved ' . $link . ' to <strong>' . e($entry->newValue) . '</strong>',
                'assigned_to' => $entry->newValue === 'Unassigned' ? 'unassigned ' . $link : 'assigned ' . $link . ' to <strong>' . e($entry->newValue) . '</strong>',
                default => 'changed ' . e($entry->field) . ' of ' . $link,
            }; ?>
        <li class="activity">
          <p class="activity__text"><strong><?= e($entry->changedByName) ?></strong> <?= $text ?></p>
          <p class="activity__time text-xs text-subtle"><?= e(time_ago($entry->createdAt)) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </section>
</div>
