<?php
/** Error page for 403 / 404 / 419 / 500. @var int $status @var string $title @var string $message */
use App\Core\Auth;
?>
<header class="auth-card__header">
  <p class="error-code"><?= (int) $status ?></p>
  <h1 class="auth-card__title"><?= e($title) ?></h1>
  <p class="auth-card__subtitle"><?= e($message) ?></p>
</header>
<a class="btn btn--primary btn--lg btn--block" href="<?= url(Auth::check() ? '/dashboard' : '/login') ?>">
  <?= Auth::check() ? 'Back to dashboard' : 'Go to sign in' ?>
</a>
