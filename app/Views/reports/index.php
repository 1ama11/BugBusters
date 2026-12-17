<?php
/**
 * Reports & Analytics (FR-9.1 to FR-9.7). Ported from Yahia's Phase I pages/reports.html + js/reports.js.
 * Statistics and the project table are rendered here; reports.js draws the two charts with the
 * locally stored Chart.js and shows "Chart unavailable" if it cannot (FR-9.7).
 * @var array $report  see ReportService::reportData()
 */
use App\Core\View;
use App\Models\Bug;

View::push('styles', 'dashboard.css');
View::push('scripts', 'reports.js');
$chartData = [
    'trend'    => $report['trend'],
    'severity' => array_map(static fn (string $s) => ['label' => $s, 'count' => (int) ($report['by_severity'][$s] ?? 0)], Bug::SEVERITIES),
];
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">Reports &amp; Analytics</h2>
    <p class="page-header__subtitle">Analyze bug trends and resolution performance.</p>
  </div>
</div>

<!-- FR-9.1 to FR-9.3 -->
<section class="stats-grid" aria-label="Report statistics">
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('calendar', 16) ?>Avg. resolution time</p>
    <p class="stat-card__value"><?= $report['avg_resolution_days'] === null ? '—' : number_format($report['avg_resolution_days'], 1) . ' days' ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('alert', 16) ?>Critical bugs open</p>
    <p class="stat-card__value"><?= (int) $report['critical_open'] ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('bug', 16) ?>Reported this week</p>
    <p class="stat-card__value"><?= (int) $report['reported_last_7'] ?></p>
  </article>
  <article class="card stat-card">
    <p class="stat-card__label"><?= icon('check-circle', 16) ?>Resolution rate</p>
    <p class="stat-card__value"><?= $report['total'] ? $report['resolution_rate'] . '%' : '—' ?></p>
    <p class="stat-card__hint"><?= (int) $report['resolved_count'] ?> of <?= (int) $report['total'] ?> resolved or closed</p>
  </article>
</section>

<div class="dash-grid">
  <section class="card" aria-labelledby="trend-title">
    <div class="card__header">
      <div>
        <h3 class="card__title" id="trend-title">Bug trends</h3>
        <p class="card__subtitle">Reported vs. resolved, last 6 months</p>
      </div>
    </div>
    <div class="card__body">
      <div class="chart-box"><canvas id="trend-chart" role="img" aria-label="Line chart of bugs reported and resolved per month"></canvas></div>
    </div>
  </section>

  <section class="card" aria-labelledby="severity-title">
    <div class="card__header"><h3 class="card__title" id="severity-title">Bugs by severity</h3></div>
    <div class="card__body">
      <div class="chart-box"><canvas id="severity-chart" role="img" aria-label="Doughnut chart of bugs by severity"></canvas></div>
    </div>
  </section>
</div>

<!-- FR-9.6 -->
<section class="card mt-6" aria-labelledby="projects-title">
  <div class="card__header"><h3 class="card__title" id="projects-title">Bugs by project</h3></div>
  <?php if (!$report['by_project']): ?>
    <?= empty_state('No projects yet', '', 'folder') ?>
  <?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th scope="col">Project</th><th scope="col" class="num">Total</th><th scope="col" class="num">Open</th>
          <th scope="col" class="num">Critical open</th><th scope="col">Done</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($report['by_project'] as $p): ?>
        <tr>
          <td><a href="<?= e(url('/bugs', ['project_id' => $p['id']])) ?>"><?= e($p['name']) ?></a></td>
          <td class="num"><?= $p['total'] ?></td>
          <td class="num"><?= $p['open'] ?></td>
          <td class="num"><?= $p['critical_open'] ?></td>
          <td>
            <div class="report-progress">
              <div class="progress" role="progressbar" aria-label="Resolved or closed" aria-valuenow="<?= $p['percent_done'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress__bar" style="width:<?= $p['percent_done'] ?>%"></div>
              </div>
              <span class="text-xs text-muted"><?= $p['percent_done'] ?>%</span>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<!-- Data for the charts (json_encode with HEX flags cannot break out of the script tag) -->
<script type="application/json" id="report-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<!-- Chart.js 4.6.3, stored in the project (no CDN). A classic script, so it is loaded before reports.js runs. -->
<script src="<?= asset('vendor/chart.js/chart.umd.min.js') ?>"></script>
