<?php
/**
 * Layout of the sign-in / registration pages and error pages (brand panel + centred card).
 * @var string $content  @var string|null $title
 */
use App\Core\View;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Sign in') ?> · <?= e($appName) ?></title>
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body>
  <div class="auth-page">
    <?= View::partial('partials/auth-brand', ['brandTitle' => $brandTitle ?? null, 'brandText' => $brandText ?? null]) ?>

    <main class="auth-main" id="main">
      <div class="auth-card">
        <div class="auth-card__brand brand">
          <span class="brand__logo"><?= icon('bug', 18) ?></span>
          <span><?= e($appName) ?></span>
        </div>
        <?= $content ?>
      </div>
    </main>
  </div>

  <?= View::partial('partials/flash') ?>

  <script type="module" src="<?= asset('js/app.js') ?>"></script>
<?php foreach (View::stack('scripts') as $script): ?>
  <script type="module" src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
