<?php
/**
 * Bug list (UR-4.1, FR-8.1 to FR-8.7). Ported from Youssef's Phase I pages/bugs.html + js/bugs.js:
 * filtering, search, sorting and paging now run in SQL (PdoBugRepository::search).
 * @var list<App\Models\Bug> $bugs @var int $total @var int $page @var int $perPage
 * @var array $filters @var string $sort @var list<App\Models\Project> $projects @var bool $canReport
 */
use App\Core\View;
use App\Models\Bug;

View::push('styles', 'bugs.css');
$query = array_filter($filters + ['sort' => $sort === 'newest' ? '' : $sort], static fn ($v) => $v !== '');
$hasFilters = array_filter($filters, static fn ($v) => $v !== '') !== [];
?>
<div class="bugs-container">
  <header class="bugs-top-nav">
    <div class="bugs-brand"><span class="bugs-brand-dot"></span><span>BugTrack</span></div>
    <nav class="bugs-nav-tabs" aria-label="Bugs">
      <a href="<?= url('/bugs') ?>" class="bugs-nav-link active" aria-current="page">Bug List</a>
      <?php if ($canReport): ?><a href="<?= url('/bugs/create') ?>" class="bugs-nav-link">Report Bug</a><?php endif; ?>
    </nav>
  </header>

  <div class="bugs-page-header">
    <div>
      <h1>Bug List</h1>
      <p>Browse, search, and manage reported bugs across all projects.</p>
    </div>
    <?php if ($canReport): ?><a class="btn-report-bug" href="<?= url('/bugs/create') ?>">+ Report New Bug</a><?php endif; ?>
  </div>

  <form class="bugs-toolbar" method="get" action="<?= url('/bugs') ?>" data-auto-submit role="search">
    <label class="sr-only" for="bugSearchInput">Search bugs</label>
    <input type="search" id="bugSearchInput" name="q" class="bugs-search" value="<?= e($filters['q']) ?>"
           placeholder="Search by title, ID, or description..." autocomplete="off">

    <?php foreach (['status' => [Bug::STATUSES, 'All Statuses'], 'severity' => [Bug::SEVERITIES, 'All Severities'], 'priority' => [Bug::PRIORITIES, 'All Priorities']] as $name => [$options, $allLabel]): ?>
      <label class="sr-only" for="filter-<?= $name ?>">Filter by <?= $name ?></label>
      <select id="filter-<?= $name ?>" name="<?= $name ?>" class="bugs-filter">
        <option value=""><?= $allLabel ?></option>
        <?php foreach ($options as $option): ?>
          <option value="<?= e($option) ?>"<?= $filters[$name] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endforeach; ?>

    <label class="sr-only" for="filter-project">Filter by project</label>
    <select id="filter-project" name="project_id" class="bugs-filter">
      <option value="">All Projects</option>
      <?php foreach ($projects as $project): ?>
        <option value="<?= $project->id ?>"<?= $filters['project_id'] === $project->id ? ' selected' : '' ?>><?= e($project->name) ?></option>
      <?php endforeach; ?>
    </select>

    <label class="sr-only" for="sortBugs">Sort bugs</label>
    <select id="sortBugs" name="sort" class="bugs-sort">
      <?php foreach (['newest' => 'Newest First', 'oldest' => 'Oldest First', 'priority' => 'Highest Priority', 'severity' => 'Highest Severity'] as $value => $label): ?>
        <option value="<?= $value ?>"<?= $sort === $value ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>

    <?php if ($hasFilters): ?><a class="btn-clear-filters" href="<?= url('/bugs') ?>">Clear Filters</a><?php endif; ?>
    <noscript><button type="submit" class="btn-clear-filters">Apply</button></noscript>
  </form>

  <?php if (!$bugs): ?>
    <div class="bugs-state">
      <h3>No bugs found</h3>
      <p><?= $hasFilters ? 'Try adjusting your search or filters, or report a new bug.' : 'No bugs have been reported yet.' ?></p>
    </div>
  <?php else: ?>
    <div class="bugs-table-wrapper">
      <table class="bugs-table">
        <thead>
          <tr>
            <th scope="col">BUG ID</th><th scope="col">TITLE</th><th scope="col">PROJECT</th><th scope="col">SEVERITY</th>
            <th scope="col">PRIORITY</th><th scope="col">STATUS</th><th scope="col">REPORTED BY</th><th scope="col">DATE</th><th scope="col">ACTION</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bugs as $bug): ?>
          <tr>
            <td class="bug-id-cell"><?= e($bug->displayId()) ?></td>
            <td class="bug-title-cell"><?= e($bug->title) ?></td>
            <td><?= e($bug->projectName ?? '—') ?></td>
            <td><?= badge($bug->severity) ?></td>
            <td><?= badge($bug->priority) ?></td>
            <td><?= badge($bug->status) ?></td>
            <td><?= e($bug->reporterName ?? '—') ?></td>
            <td><?= e(format_date($bug->createdAt)) ?></td>
            <td><a class="btn-view-bug" href="<?= url('/bugs/' . $bug->id) ?>" aria-label="View <?= e($bug->displayId()) ?>">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= View::partial('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => '/bugs', 'query' => $query]) ?>
  <?php endif; ?>
</div>
