<?php
/**
 * Projects page (FR-3.1, FR-3.2, FR-3.4). Ported from Phase I pages/projects.html + js/projects.js.
 * @var list<App\Models\Project> $projects @var array $stats @var array $counts @var array $filters
 * @var array $usersById @var bool $canCreate @var App\Services\PermissionService $permissions
 */
use App\Core\View;

View::push('styles', 'admin.css');
$base = ['q' => $filters['q'], 'sort' => $filters['sort']] + ($filters['mine'] ? ['mine' => '1'] : []);
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">Projects</h2>
    <p class="page-header__subtitle">Every software project in the workspace, with its team and bug health.</p>
  </div>
  <?php if ($canCreate): ?>
  <div class="page-header__actions">
    <a class="btn btn--primary" href="<?= url('/projects/create') ?>"><?= icon('plus', 16) ?>New project</a>
  </div>
  <?php endif; ?>
</div>

<div class="projects-toolbar">
  <nav class="segmented" aria-label="Filter by status">
    <?php foreach ($counts as $status => $count): ?>
      <a class="segmented__btn" href="<?= e(url('/projects', array_filter($base + ['status' => $status === 'All' ? '' : $status]))) ?>"
         aria-pressed="<?= $filters['status'] === $status ? 'true' : 'false' ?>"<?= $filters['status'] === $status ? ' aria-current="page"' : '' ?>>
        <?= e($status) ?><span class="segmented__count"><?= $count ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <form class="projects-toolbar__right" method="get" action="<?= url('/projects') ?>" data-auto-submit role="search">
    <?php if ($filters['status'] !== 'All'): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
    <div class="input-group projects-toolbar__search">
      <span class="input-group__icon"><?= icon('search', 16) ?></span>
      <label class="sr-only" for="project-search">Search projects</label>
      <input class="input" type="search" id="project-search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search projects…" autocomplete="off">
    </div>
    <label class="sr-only" for="project-sort">Sort projects</label>
    <select class="select projects-toolbar__sort" id="project-sort" name="sort">
      <?php foreach (['updated' => 'Recently updated', 'name' => 'Name (A–Z)', 'bugs' => 'Most bugs', 'open' => 'Most open bugs'] as $value => $label): ?>
        <option value="<?= $value ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="check check--pill">
      <input type="checkbox" name="mine" value="1"<?= $filters['mine'] ? ' checked' : '' ?> onchange="this.form.requestSubmit()">
      <span>My projects</span>
    </label>
    <noscript><button type="submit" class="btn btn--secondary btn--sm">Apply</button></noscript>
  </form>
</div>

<p class="text-sm text-subtle results-meta" aria-live="polite"><?= count($projects) ?> <?= count($projects) === 1 ? 'project' : 'projects' ?></p>

<?php if (!$projects): ?>
  <div class="card"><?= empty_state('No projects found', 'Try another status, search term or sort.', 'folder') ?></div>
<?php else: ?>
<div class="projects-grid">
  <?php foreach ($projects as $project):
      $s = $stats[$project->id] ?? ['total' => 0, 'open' => 0, 'done' => 0];
      $percent = $s['total'] ? (int) round($s['done'] / $s['total'] * 100) : 0;
      $manager = $usersById[$project->managerId] ?? null; ?>
  <article class="card project-card">
    <div class="project-card__top">
      <span class="project-key" aria-label="Project key"><?= e($project->key) ?></span>
      <?= badge($project->status) ?>
    </div>
    <h3 class="project-card__title"><a class="project-card__link" href="<?= url('/projects/' . $project->id) ?>"><?= e($project->name) ?></a></h3>
    <p class="project-card__desc"><?= e($project->description) ?></p>

    <div class="project-card__stats">
      <span><?= icon('bug', 15) ?><strong><?= $s['total'] ?></strong> <?= $s['total'] === 1 ? 'bug' : 'bugs' ?></span>
      <span class="<?= $s['open'] ? 'text-warning' : '' ?>"><strong><?= $s['open'] ?></strong> open</span>
      <span class="project-card__percent"><?= $percent ?>% resolved</span>
    </div>
    <div class="progress" role="progressbar" aria-label="Resolved bugs" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
      <div class="progress__bar" style="width:<?= $percent ?>%"></div>
    </div>

    <div class="project-card__footer">
      <div class="user-cell">
        <?= avatar($manager?->id, $manager?->name, 'sm') ?>
        <div class="user-cell__text">
          <span class="user-cell__name text-sm"><?= e($manager?->name ?? 'Unassigned') ?></span>
          <span class="user-cell__meta text-xs">Updated <?= e(time_ago($project->updatedAt)) ?></span>
        </div>
      </div>
      <div class="row">
        <?= View::partial('projects/_members', ['memberIds' => $project->memberIds, 'usersById' => $usersById]) ?>
        <?php if ($permissions->can($currentUser, 'projects.edit', $project)): ?>
          <a class="icon-btn icon-btn--sm project-card__edit" href="<?= url('/projects/' . $project->id . '/edit') ?>" aria-label="Edit <?= e($project->name) ?>" title="Edit project"><?= icon('edit', 16) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
