<?php /** Compact bug list used on the dashboard. @var list<App\Models\Bug> $bugs @var bool|null $showDeadline */ ?>
<ul class="dash-bug-list" role="list">
  <?php foreach ($bugs as $bug): ?>
  <li>
    <a class="dash-bug-list__item" href="<?= url('/bugs/' . $bug->id) ?>">
      <span class="mono text-subtle"><?= e($bug->displayId()) ?></span>
      <span class="dash-bug-list__title"><?= e($bug->title) ?></span>
      <?php if (!empty($showDeadline)): ?>
        <span class="text-xs text-subtle">Due <?= e(format_date($bug->deadline)) ?></span>
      <?php endif; ?>
      <?= badge($bug->priority) ?>
      <?= badge($bug->status) ?>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
