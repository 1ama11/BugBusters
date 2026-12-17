<?php
/**
 * Project details (FR-3.3). Was the project modal in Phase I.
 * @var App\Models\Project $project @var array $stats @var array $byStatus @var array $usersById
 * @var list<App\Models\Bug> $recentBugs @var bool $canEdit
 */
use App\Core\View;

View::push('styles', 'admin.css');
$manager = $usersById[$project->managerId] ?? null;
$members = array_values(array_filter(array_map(fn ($id) => $usersById[$id] ?? null, $project->memberIds)));
?>
<div class="page-header">
  <div>
    <a class="btn btn--ghost btn--sm" href="<?= url('/projects') ?>"><?= icon('arrow-left', 16) ?>Back to projects</a>
    <p class="modal__eyebrow mt-2"><span class="project-key"><?= e($project->key) ?></span> <?= badge($project->status) ?></p>
    <h2 class="page-header__title"><?= e($project->name) ?></h2>
  </div>
  <div class="page-header__actions">
    <a class="btn btn--secondary" href="<?= url('/bugs', ['project_id' => $project->id]) ?>">View all bugs</a>
    <?php if ($canEdit): ?><a class="btn btn--primary" href="<?= url('/projects/' . $project->id . '/edit') ?>"><?= icon('edit', 16) ?>Edit project</a><?php endif; ?>
  </div>
</div>

<section class="card">
  <div class="card__body">
    <p class="project-detail__desc"><?= e($project->description) ?></p>

    <div class="status-breakdown" aria-label="Bugs by status">
      <?php foreach ($byStatus as $status => $count): ?>
        <div class="status-breakdown__item"><span class="status-breakdown__value"><?= $count ?></span><?= badge($status) ?></div>
      <?php endforeach; ?>
    </div>

    <div class="project-detail__grid">
      <section>
        <h3 class="section-title">Details</h3>
        <dl class="detail-list">
          <dt>Project ID</dt><dd class="mono"><?= e($project->displayId()) ?></dd>
          <dt>Manager</dt><dd><?= e($manager?->name ?? 'Unassigned') ?></dd>
          <dt>Total bugs</dt><dd><?= $stats['total'] ?> (<?= $stats['open'] ?> open)</dd>
          <dt>Created</dt><dd><?= e(format_date($project->createdAt)) ?></dd>
          <dt>Last updated</dt><dd><?= e(format_date($project->updatedAt, true)) ?></dd>
        </dl>
      </section>
      <section>
        <h3 class="section-title">Team · <?= count($members) ?></h3>
        <?php if ($members): ?>
        <ul class="member-list" role="list">
          <?php foreach ($members as $m): ?><li class="user-cell"><?= avatar($m->id, $m->name, 'sm') ?><span class="user-cell__name text-sm"><?= e($m->name) ?></span><?= role_badge($m->role) ?></li><?php endforeach; ?>
        </ul>
        <?php else: ?><p class="text-sm text-subtle">No team members yet.</p><?php endif; ?>
      </section>
    </div>

    <section class="mt-6">
      <h3 class="section-title">Recently updated bugs</h3>
      <?php if ($recentBugs): ?>
      <ul class="bug-list" role="list">
        <?php foreach ($recentBugs as $bug): ?>
        <li><a class="bug-list__item" href="<?= url('/bugs/' . $bug->id) ?>">
          <span class="mono text-subtle"><?= e($bug->displayId()) ?></span>
          <span class="bug-list__title"><?= e($bug->title) ?></span>
          <?= badge($bug->priority) ?> <?= badge($bug->status) ?>
        </a></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?><p class="text-sm text-subtle">No bugs reported for this project yet.</p><?php endif; ?>
    </section>

    <?php if ($canEdit && $stats['total'] === 0): ?>
    <form class="mt-6" method="post" action="<?= url('/projects/' . $project->id . '/delete') ?>" data-danger
          data-confirm="This permanently deletes the project and its team list." data-confirm-title="Delete <?= e($project->name) ?>?" data-confirm-button="Delete project">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash', 16) ?>Delete project</button>
    </form>
    <?php endif; ?>
  </div>
</section>
