<?php
/**
 * Layout of every signed-in page: sidebar + top bar + content (same structure as Phase I).
 * @var string $content  @var string $title  @var string|null $pageId  @var App\Models\User $currentUser
 */
use App\Core\Auth;
use App\Core\View;

$collapsed = (bool) Auth::preference('sidebar_collapsed', 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? '') ?> · <?= e($appName) ?></title>
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?php foreach (View::stack('styles') as $style): ?>
  <link rel="stylesheet" href="<?= asset('css/' . $style) ?>">
<?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to content</a>

  <div class="app-shell<?= $collapsed ? ' sidebar-collapsed' : '' ?>">
    <?= View::partial('partials/sidebar', ['pageId' => $pageId ?? '']) ?>

    <div class="main">
      <?= View::partial('partials/topbar', ['title' => $title ?? '', 'pageId' => $pageId ?? '']) ?>

      <main class="content" id="main-content" tabindex="-1">
        <?= $content ?>
      </main>
    </div>
  </div>

  <?= View::partial('partials/flash') ?>

  <script type="module" src="<?= asset('js/app.js') ?>"></script>
<?php foreach (View::stack('scripts') as $script): ?>
  <script type="module" src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
