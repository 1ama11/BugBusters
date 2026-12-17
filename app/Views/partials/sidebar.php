<?php
/**
 * Sidebar navigation, ported from Phase I js/app.js renderSidebar().
 * Items the role may not use are not rendered at all (FR-0.1, FR-0.3).
 * @var App\Models\User $currentUser  @var App\Services\PermissionService $permissions  @var string $pageId
 */
$sections = [
    'Workspace' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'dashboard', 'permission' => null],
        ['id' => 'bugs', 'label' => 'All Bugs', 'href' => '/bugs', 'icon' => 'bug', 'permission' => 'bugs.view'],
        ['id' => 'report-bug', 'label' => 'Report Bug', 'href' => '/bugs/create', 'icon' => 'plus-circle', 'permission' => 'bugs.report'],
        ['id' => 'projects', 'label' => 'Projects', 'href' => '/projects', 'icon' => 'folder', 'permission' => 'projects.view'],
        ['id' => 'reports', 'label' => 'Reports & Analytics', 'href' => '/reports', 'icon' => 'chart', 'permission' => 'reports.view'],
    ],
    'Administration' => [
        ['id' => 'users', 'label' => 'User Management', 'href' => '/users', 'icon' => 'users', 'permission' => 'users.manage', 'adminOnly' => true],
        ['id' => 'settings', 'label' => 'Settings', 'href' => '/settings', 'icon' => 'settings', 'permission' => null],
    ],
];
?>
<aside class="sidebar" id="app-sidebar" aria-label="Main navigation">
  <div class="sidebar__header">
    <a class="brand" href="<?= url('/dashboard') ?>" aria-label="<?= e($appName) ?> home">
      <span class="brand__logo"><?= icon('bug', 18) ?></span>
      <span class="brand__name"><?= e($appName) ?></span>
    </a>
    <button type="button" class="icon-btn sidebar__close" id="sidebar-close" aria-label="Close navigation"><?= icon('x', 18) ?></button>
  </div>
  <nav class="sidebar__nav">
<?php foreach ($sections as $label => $items):
    $visible = array_filter($items, fn ($item) => $item['permission'] === null || $permissions->can($currentUser, $item['permission']));
    if (!$visible) { continue; } ?>
    <div class="nav-section">
      <p class="nav-section__label"><?= e($label) ?></p>
      <ul class="nav-list" role="list">
<?php foreach ($visible as $item): $active = $item['id'] === $pageId; ?>
        <li>
          <a class="nav-link<?= $active ? ' is-active' : '' ?>" href="<?= url($item['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?> title="<?= e($item['label']) ?>">
            <?= icon($item['icon'], 18, 'nav-link__icon') ?>
            <span class="nav-link__label"><?= e($item['label']) ?></span>
            <?php if (!empty($item['adminOnly'])): ?><span class="nav-link__tag">Admin</span><?php endif; ?>
          </a>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
<?php endforeach; ?>
  </nav>
  <div class="sidebar__footer">
    <button type="button" class="nav-link sidebar__collapse" id="sidebar-collapse" aria-label="Collapse sidebar">
      <?= icon('chevrons-left', 18, 'nav-link__icon') ?>
      <span class="nav-link__label">Collapse</span>
    </button>
  </div>
</aside>
