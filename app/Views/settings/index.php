<?php
/**
 * Settings (FR-10.1 to FR-10.7). Ported from Phase I pages/settings.html + js/settings.js.
 * Each section is its own form, so a failed save keeps the other sections untouched.
 * @var App\Models\User $user @var array $preferences @var array $system @var bool $isAdmin @var array $errors
 */
use App\Controllers\SettingsController as S;
use App\Core\View;
use App\Models\Bug;

View::push('styles', 'admin.css');
View::push('scripts', 'settings.js');
$fieldClass = fn (string $name) => 'field' . (isset($errors[$name]) ? ' has-error' : '');
$sys = fn (string $key) => old($key, $system[$key]);
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">Settings</h2>
    <p class="page-header__subtitle">Your profile and preferences apply only to you. System settings affect everyone and are restricted to administrators.</p>
  </div>
</div>

<div class="settings-layout">
  <nav class="settings-nav" aria-label="Settings sections">
    <p class="settings-nav__group">Personal</p>
    <a class="settings-nav__link" href="#profile"><?= icon('user', 16) ?>Profile</a>
    <a class="settings-nav__link" href="#preferences"><?= icon('settings', 16) ?>Preferences</a>
    <a class="settings-nav__link" href="#notifications"><?= icon('bell', 16) ?>Notifications</a>
    <a class="settings-nav__link" href="#security"><?= icon('lock', 16) ?>Password</a>
    <p class="settings-nav__group">Workspace</p>
    <a class="settings-nav__link" href="#system"><?= icon('shield', 16) ?>System<span class="settings-nav__lock" title="Admin only"><?= icon('lock', 13) ?></span></a>
  </nav>

  <div class="settings-sections">
    <!-- ========== Profile (FR-10.2) ========== -->
    <section class="card settings-card" id="profile" aria-labelledby="profile-title">
      <form method="post" action="<?= url('/settings/profile') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="card__header">
          <div><h3 class="card__title" id="profile-title">Profile</h3><p class="card__subtitle">How you appear to your teammates.</p></div>
          <span class="scope-tag scope-tag--personal">Personal</span>
        </div>
        <div class="card__body">
          <div class="profile-summary">
            <?= avatar($user->id, $user->name, 'lg') ?>
            <div>
              <p class="profile-summary__name"><?= e($user->name) ?></p>
              <p class="text-muted"><?= e($user->jobTitle ?: 'No job title') ?></p>
              <div class="row mt-2"><?= role_badge($user->role) ?></div>
            </div>
          </div>
          <div class="form-grid mt-6">
            <div class="form-row">
              <div class="<?= $fieldClass('name') ?>">
                <label class="field__label" for="profile-name">Full name<span class="required" aria-hidden="true">*</span></label>
                <input class="input" type="text" id="profile-name" name="name" value="<?= e(old('name', $user->name)) ?>" maxlength="60" autocomplete="name" required>
                <?= field_error($errors, 'name') ?>
              </div>
              <div class="<?= $fieldClass('job_title') ?>">
                <label class="field__label" for="profile-job">Job title</label>
                <input class="input" type="text" id="profile-job" name="job_title" value="<?= e(old('job_title', (string) $user->jobTitle)) ?>" maxlength="60" placeholder="e.g. Frontend Developer">
                <?= field_error($errors, 'job_title') ?>
              </div>
            </div>
            <div class="form-row">
              <div class="field">
                <label class="field__label" for="profile-email">Email</label>
                <input class="input" type="email" id="profile-email" value="<?= e($user->email) ?>" readonly>
                <p class="field__hint">Used to sign in. Can't be changed.</p>
              </div>
              <div class="field">
                <label class="field__label" for="profile-role">Role</label>
                <input class="input" type="text" id="profile-role" value="<?= e($user->role) ?>" readonly>
                <p class="field__hint">Roles are assigned by administrators.</p>
              </div>
            </div>
          </div>
        </div>
        <div class="card__footer">
          <button type="reset" class="btn btn--ghost">Discard</button>
          <button type="submit" class="btn btn--primary">Save profile</button>
        </div>
      </form>
    </section>

    <!-- ========== Preferences (FR-10.3) ========== -->
    <section class="card settings-card" id="preferences" aria-labelledby="preferences-title">
      <form method="post" action="<?= url('/settings/preferences') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="card__header">
          <div><h3 class="card__title" id="preferences-title">Preferences</h3><p class="card__subtitle">Every date in the app follows your chosen format.</p></div>
          <span class="scope-tag scope-tag--personal">Personal</span>
        </div>
        <div class="card__body setting-rows">
          <div class="setting-row">
            <div class="setting-row__text">
              <label class="setting-row__label" for="pref-date-format">Date format</label>
              <p class="setting-row__hint">Preview: <strong id="date-preview"></strong></p>
            </div>
            <select class="select setting-row__control" id="pref-date-format" name="date_format">
              <?php foreach (S::DATE_FORMATS as $value => $label): ?>
                <option value="<?= $value ?>"<?= $preferences['date_format'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="setting-row">
            <div class="setting-row__text">
              <label class="setting-row__label" for="pref-sidebar">Collapsed sidebar</label>
              <p class="setting-row__hint">Show only icons in the sidebar on large screens.</p>
            </div>
            <label class="switch"><input type="checkbox" role="switch" id="pref-sidebar" name="sidebar_collapsed" value="1"<?= $preferences['sidebar_collapsed'] ? ' checked' : '' ?>><span class="switch__track"></span></label>
          </div>
        </div>
        <div class="card__footer">
          <button type="submit" class="btn btn--primary">Save preferences</button>
        </div>
      </form>
    </section>

    <!-- ========== Notifications (FR-10.4, FR-10.5) ========== -->
    <section class="card settings-card" id="notifications" aria-labelledby="notifications-title">
      <form method="post" action="<?= url('/settings/notifications') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="card__header">
          <div><h3 class="card__title" id="notifications-title">Notifications</h3><p class="card__subtitle">Choose what you'd like to hear about.</p></div>
          <span class="scope-tag scope-tag--personal">Personal</span>
        </div>
        <div class="card__body">
          <p class="alert alert--info"><?= icon('info', 18) ?><span>Notifications appear under the bell in the top bar. Email delivery is not part of this version: the Email choice is saved, but no emails are sent.</span></p>
          <div class="setting-rows mt-4">
            <?php foreach (S::NOTIFICATION_TYPES as $column => [$label, $hint]): ?>
            <div class="setting-row">
              <div class="setting-row__text">
                <label class="setting-row__label" for="<?= $column ?>"><?= e($label) ?></label>
                <p class="setting-row__hint"><?= e($hint) ?></p>
              </div>
              <label class="switch"><input type="checkbox" role="switch" id="<?= $column ?>" name="<?= $column ?>" value="1"<?= !empty($preferences[$column]) ? ' checked' : '' ?>><span class="switch__track"></span></label>
            </div>
            <?php endforeach; ?>
          </div>
          <fieldset class="channel-picker">
            <legend class="setting-row__label">Delivery channel</legend>
            <div class="channel-picker__options">
              <?php foreach (S::CHANNELS as $value => $label): ?>
                <label class="channel-option"><input type="radio" name="notify_channel" value="<?= $value ?>"<?= $preferences['notify_channel'] === $value ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
              <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'notify_channel') ?>
          </fieldset>
        </div>
        <div class="card__footer">
          <button type="submit" class="btn btn--secondary" formaction="<?= url('/settings/test-notification') ?>"><?= icon('bell', 16) ?>Send test notification</button>
          <button type="submit" class="btn btn--primary">Save notifications</button>
        </div>
      </form>
    </section>

    <!-- ========== Password (Phase II) ========== -->
    <section class="card settings-card" id="security" aria-labelledby="security-title">
      <form method="post" action="<?= url('/settings/password') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="card__header">
          <div><h3 class="card__title" id="security-title">Password</h3><p class="card__subtitle">At least 8 characters, with a letter and a digit.</p></div>
          <span class="scope-tag scope-tag--personal">Personal</span>
        </div>
        <div class="card__body form-grid">
          <?php foreach (['current_password' => 'Current password', 'new_password' => 'New password', 'new_password_confirmation' => 'Confirm new password'] as $name => $label): ?>
          <div class="<?= $fieldClass($name) ?>">
            <label class="field__label" for="<?= $name ?>"><?= e($label) ?><span class="required" aria-hidden="true">*</span></label>
            <div class="input-group input-group--trailing">
              <input class="input" type="password" id="<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $name === 'current_password' ? 'current-password' : 'new-password' ?>" required>
              <button type="button" class="icon-btn input-group__button" data-toggle-password="<?= $name ?>" aria-label="Show password" aria-pressed="false"></button>
            </div>
            <?= field_error($errors, $name) ?>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="card__footer">
          <button type="submit" class="btn btn--primary">Change password</button>
        </div>
      </form>
    </section>

    <!-- ========== System (FR-10.6, Table 11) ========== -->
    <section class="card settings-card settings-card--admin" id="system" aria-labelledby="system-title">
      <div class="card__header">
        <div><h3 class="card__title" id="system-title">System settings</h3><p class="card__subtitle">Workspace-wide options that affect every user.</p></div>
        <span class="scope-tag scope-tag--admin"><?= icon('lock', 12) ?>Admin only</span>
      </div>

      <?php if (!$isAdmin): ?>
      <div class="card__body locked-panel">
        <span class="locked-panel__icon"><?= icon('lock', 22) ?></span>
        <p class="locked-panel__title">Restricted to administrators</p>
        <p class="text-sm text-muted">System settings are managed by your workspace admins. Contact an administrator if something here needs to change.</p>
      </div>
      <?php else: ?>
      <form method="post" action="<?= url('/settings/system') ?>" novalidate
            data-confirm="These settings apply to every user in the workspace." data-confirm-title="Save system settings?" data-confirm-button="Save for everyone">
        <?= csrf_field() ?>
        <div class="card__body form-grid">
          <div class="form-row">
            <div class="<?= $fieldClass('app_name') ?>">
              <label class="field__label" for="sys-app-name">Application name<span class="required" aria-hidden="true">*</span></label>
              <input class="input" type="text" id="sys-app-name" name="app_name" value="<?= e($sys('app_name')) ?>" maxlength="30" required>
              <p class="field__hint">Shown in the sidebar and on the sign-in page.</p>
              <?= field_error($errors, 'app_name') ?>
            </div>
            <div class="<?= $fieldClass('session_timeout_hours') ?>">
              <label class="field__label" for="sys-session">Session timeout</label>
              <select class="select" id="sys-session" name="session_timeout_hours">
                <?php foreach (S::TIMEOUTS as $value => $label): ?><option value="<?= $value ?>"<?= $sys('session_timeout_hours') === (string) $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
              <p class="field__hint">Users are signed out after this long without activity.</p>
              <?= field_error($errors, 'session_timeout_hours') ?>
            </div>
          </div>
          <div class="form-row">
            <div class="field">
              <label class="field__label" for="sys-priority">Default bug priority</label>
              <select class="select" id="sys-priority" name="default_bug_priority">
                <?php foreach (Bug::PRIORITIES as $p): ?><option<?= $sys('default_bug_priority') === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label class="field__label" for="sys-severity">Default bug severity</label>
              <select class="select" id="sys-severity" name="default_bug_severity">
                <?php foreach (Bug::SEVERITIES as $sv): ?><option<?= $sys('default_bug_severity') === $sv ? ' selected' : '' ?>><?= e($sv) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="<?= $fieldClass('max_attachment_mb') ?>">
              <label class="field__label" for="sys-attachment">Max attachment size (MB)</label>
              <input class="input" type="number" id="sys-attachment" name="max_attachment_mb" value="<?= e($sys('max_attachment_mb')) ?>" min="1" max="25" step="1" required>
              <?= field_error($errors, 'max_attachment_mb') ?>
            </div>
          </div>
          <div class="setting-row setting-row--boxed">
            <div class="setting-row__text">
              <label class="setting-row__label" for="sys-registration">Allow public registration</label>
              <p class="setting-row__hint">When off, the sign-up page is disabled and only admins can grant access.</p>
            </div>
            <label class="switch"><input type="checkbox" role="switch" id="sys-registration" name="allow_registration" value="1"<?= $system['allow_registration'] === '1' ? ' checked' : '' ?>><span class="switch__track"></span></label>
          </div>
        </div>
        <div class="card__footer">
          <button type="reset" class="btn btn--ghost">Discard</button>
          <button type="submit" class="btn btn--primary">Save system settings</button>
        </div>
      </form>
      <?php endif; ?>
    </section>
  </div>
</div>
