<?php /** Brand / marketing panel of the auth pages (hidden on small screens). Ported from Phase I login.html. */ ?>
<aside class="auth-brand" aria-hidden="true">
  <div class="brand">
    <span class="brand__logo"><?= icon('bug', 18) ?></span>
    <span><?= e($appName) ?></span>
  </div>

  <div class="auth-brand__copy">
    <h2 class="auth-brand__title"><?= e($brandTitle ?? 'Ship better software, one fixed bug at a time.') ?></h2>
    <p class="auth-brand__text"><?= e($brandText ?? 'Report, assign and track issues across every project — in one clean workspace for developers, testers and managers.') ?></p>
    <div class="auth-features">
      <p class="auth-feature"><?= icon('check', 18) ?>Role-based workspaces for every team member</p>
      <p class="auth-feature"><?= icon('check', 18) ?>Full status history on every bug</p>
      <p class="auth-feature"><?= icon('check', 18) ?>Projects, reports and analytics in one place</p>
    </div>
  </div>

  <div class="auth-preview">
    <div class="auth-preview__card"><span class="auth-preview__id">BUG-005</span><span class="auth-preview__title">App crashes when enabling Face ID</span><?= badge('Critical') ?></div>
    <div class="auth-preview__card"><span class="auth-preview__id">BUG-002</span><span class="auth-preview__title">Invoice PDF shows wrong currency</span><?= badge('In Progress') ?></div>
    <div class="auth-preview__card"><span class="auth-preview__id">BUG-003</span><span class="auth-preview__title">Password reset email never arrives</span><?= badge('Resolved') ?></div>
  </div>
</aside>
