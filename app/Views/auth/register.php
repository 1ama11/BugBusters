<?php
/**
 * Registration page (UR-1.1, UR-1.2, FR-1.1 to FR-1.3). Ported from Phase I pages/register.html.
 * @var array $errors @var list<string> $roles @var bool $registrationOn
 */
use App\Core\View;

View::push('scripts', 'auth.js');

/** Repeated field wrapper attributes for a field with a possible error. */
$fieldClass = fn (string $name) => 'field' . (isset($errors[$name]) ? ' has-error' : '');
$invalid = fn (string $name) => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
?>
<header class="auth-card__header">
  <h1 class="auth-card__title">Create your account</h1>
  <p class="auth-card__subtitle">It takes less than a minute.</p>
</header>

<?php if (!$registrationOn): ?>
  <div class="alert alert--error" role="alert"><?= icon('lock', 18) ?><span>Public registration is currently disabled by an administrator. Please ask an admin for an account.</span></div>
<?php endif; ?>

<form class="auth-form" id="register-form" method="post" action="<?= url('/register') ?>" novalidate>
  <?= csrf_field() ?>
  <fieldset<?= $registrationOn ? '' : ' disabled' ?>>
    <legend class="sr-only">Account details</legend>

    <div class="<?= $fieldClass('name') ?>">
      <label class="field__label" for="name">Full name<span class="required" aria-hidden="true">*</span></label>
      <input class="input" type="text" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" placeholder="e.g. Mona Ali" maxlength="60" required<?= $invalid('name') ?>>
      <?= field_error($errors, 'name') ?>
    </div>

    <div class="<?= $fieldClass('email') ?>">
      <label class="field__label" for="email">Work email<span class="required" aria-hidden="true">*</span></label>
      <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" placeholder="you@company.com" required<?= $invalid('email') ?>>
      <?= field_error($errors, 'email') ?>
    </div>

    <div class="<?= $fieldClass('role') ?>">
      <label class="field__label" for="role">Role<span class="required" aria-hidden="true">*</span></label>
      <select class="select" id="role" name="role" required<?= $invalid('role') ?>>
        <option value="">Select your role</option>
        <?php foreach ($roles as $role): ?>
          <option value="<?= e($role) ?>"<?= old('role') === $role ? ' selected' : '' ?>><?= e($role) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="field__hint">Admin accounts can't be created here.</p>
      <?= field_error($errors, 'role') ?>
    </div>

    <div class="<?= $fieldClass('password') ?>">
      <label class="field__label" for="password">Password<span class="required" aria-hidden="true">*</span></label>
      <div class="input-group input-group--trailing">
        <input class="input" type="password" id="password" name="password" autocomplete="new-password" placeholder="At least 8 characters, a letter and a digit" required aria-describedby="password-strength"<?= $invalid('password') ?>>
        <button type="button" class="icon-btn input-group__button" data-toggle-password="password" aria-label="Show password" aria-pressed="false"></button>
      </div>
      <div class="strength" id="password-strength" aria-live="polite">
        <div class="strength__bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <span class="strength__label"></span>
      </div>
      <?= field_error($errors, 'password') ?>
    </div>

    <div class="<?= $fieldClass('password_confirmation') ?>">
      <label class="field__label" for="password_confirmation">Confirm password<span class="required" aria-hidden="true">*</span></label>
      <div class="input-group input-group--trailing">
        <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Re-enter your password" required<?= $invalid('password_confirmation') ?>>
        <button type="button" class="icon-btn input-group__button" data-toggle-password="password_confirmation" aria-label="Show password" aria-pressed="false"></button>
      </div>
      <?= field_error($errors, 'password_confirmation') ?>
    </div>

    <button type="submit" class="btn btn--primary btn--lg btn--block"><span class="btn__label">Create account</span></button>
  </fieldset>
</form>

<p class="auth-switch">Already have an account? <a href="<?= url('/login') ?>">Sign in</a></p>
