<?php
/** Sign-in page (UR-1.3, FR-1.4). Ported from Phase I pages/login.html. @var array $errors */
use App\Core\View;

View::push('scripts', 'auth.js');
?>
<header class="auth-card__header">
  <h1 class="auth-card__title">Welcome back</h1>
  <p class="auth-card__subtitle">Sign in to your workspace to continue.</p>
</header>

<form class="auth-form" id="login-form" method="post" action="<?= url('/login') ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
    <label class="field__label" for="email">Email</label>
    <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username"
           placeholder="you@company.com" required<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
    <?= field_error($errors, 'email') ?>
  </div>

  <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
    <label class="field__label" for="password">Password</label>
    <div class="input-group input-group--trailing">
      <input class="input" type="password" id="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
      <button type="button" class="icon-btn input-group__button" data-toggle-password="password" aria-label="Show password" aria-pressed="false"></button>
    </div>
    <?= field_error($errors, 'password') ?>
  </div>

  <button type="submit" class="btn btn--primary btn--lg btn--block"><span class="btn__label">Sign in</span></button>
</form>

<p class="auth-switch">Don't have an account? <a href="<?= url('/register') ?>">Create one</a></p>
