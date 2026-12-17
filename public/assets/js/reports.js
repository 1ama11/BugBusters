/**
 * reports.js — draws the two report charts (FR-9.4, FR-9.5), ported from Phase I js/reports.js.
 * The numbers come from the server (SQL aggregation) in <script id="report-data">.
 * If Chart.js did not load, each chart area shows "Chart unavailable" (FR-9.7); the stats and
 * the project table are plain HTML and stay visible.
 */
import { emptyStateHTML } from './ui.js';

// Same colour per severity as the badges (Low neutral, Medium info, High warning, Critical danger)
const SEVERITY_TOKENS = { Low: '--color-neutral', Medium: '--color-info', High: '--color-warning', Critical: '--color-danger' };

const cssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

function showUnavailable() {
  document.querySelectorAll('.chart-box').forEach((box) => {
    box.innerHTML = emptyStateHTML('Chart unavailable', 'The chart library could not be loaded. The statistics and the table are still up to date.', 'chart');
  });
}

function drawCharts(data) {
  const Chart = window.Chart;
  Chart.defaults.font.family = cssVar('--font-sans');
  Chart.defaults.color = cssVar('--color-text-muted');
  const legend = { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12 } };
  const reportedColor = cssVar('--color-secondary') || cssVar('--color-primary');
  const resolvedColor = cssVar('--color-success');

  new Chart(document.getElementById('trend-chart'), {
    type: 'line',
    data: {
      labels: data.trend.map((m) => m.label),
      datasets: [
        { label: 'Reported', data: data.trend.map((m) => m.reported), borderColor: reportedColor, backgroundColor: reportedColor, tension: 0.3, pointRadius: 3 },
        { label: 'Resolved', data: data.trend.map((m) => m.resolved), borderColor: resolvedColor, backgroundColor: resolvedColor, tension: 0.3, pointRadius: 3 },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: cssVar('--color-border') } },
      },
    },
  });

  new Chart(document.getElementById('severity-chart'), {
    type: 'doughnut',
    data: {
      labels: data.severity.map((s) => s.label),
      datasets: [{
        data: data.severity.map((s) => s.count),
        backgroundColor: data.severity.map((s) => cssVar(SEVERITY_TOKENS[s.label])),
        borderColor: cssVar('--color-surface'),
        borderWidth: 2,
      }],
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend } },
  });
}

const source = document.getElementById('report-data');
if (source) {
  try {
    if (typeof window.Chart === 'undefined') throw new Error('Chart.js not loaded');
    drawCharts(JSON.parse(source.textContent));
  } catch {
    showUnavailable();
  }
}
