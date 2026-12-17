<?php
/**
 * Top bar: page title, "Report bug" button, notification bell and profile menu (FR-0.4).
 * Ported from Phase I js/app.js renderTopbar(); the bell is new in Phase II.
 * @var App\Models\User $currentUser  @var App\Services\PermissionService $permissions
 * @var int $unreadCount  @var list<App\Models\Notification> $latestNotifications
 */
$showReport = $permissions->can($currentUser, 'bugs.report') && $pageId !== 'report-bug';
?>
<header class="topbar" id="app-topbar">
  <div class="topbar__left">
    <button type="button" class="icon-btn topbar__menu" id="sidebar-open" aria-label="Open navigation" aria-controls="app-sidebar" aria-expanded="false"><?= icon('menu', 20) ?></button>
    <div class="topbar__title">
      <h1 class="page-title" id="page-title"><?= e($title) ?></h1>
    </div>
  </div>
  <div class="topbar__right">
<?php if ($showReport): ?>
    <a class="btn btn--primary btn--sm topbar__cta" href="<?= url('/bugs/create') ?>"><?= icon('plus', 16) ?><span>Report bug</span></a>
<?php endif; ?>

    <div class="dropdown" id="notification-dropdown" data-dropdown>
      <button type="button" class="icon-btn bell-btn" data-dropdown-button aria-haspopup="menu" aria-expanded="false" aria-controls="notification-menu"
              aria-label="Notifications<?= $unreadCount ? ', ' . $unreadCount . ' unread' : '' ?>">
        <?= icon('bell', 20) ?>
        <?php if ($unreadCount > 0): ?><span class="bell-btn__count" aria-hidden="true"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span><?php endif; ?>
      </button>
      <div class="dropdown__menu notification-menu" id="notification-menu" role="menu" hidden>
        <div class="notification-menu__header">
          <p class="dropdown__name">Notifications</p>
          <?php if ($unreadCount > 0): ?>
          <form method="post" action="<?= url('/notifications/read-all') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm">Mark all as read</button>
          </form>
          <?php endif; ?>
        </div>
        <?php if (!$latestNotifications): ?>
          <p class="notification-menu__empty">You have no notifications yet.</p>
        <?php endif; ?>
        <?php foreach ($latestNotifications as $n): ?>
          <a class="dropdown__item notification-item<?= $n->isRead ? '' : ' is-unread' ?>" role="menuitem"
             href="<?= $n->bugId ? url('/bugs/' . $n->bugId) : url('/notifications') ?>">
            <span class="notification-item__text"><?= e($n->message) ?></span>
            <span class="notification-item__time"><?= e(time_ago($n->createdAt)) ?></span>
          </a>
        <?php endforeach; ?>
        <div class="dropdown__divider" role="separator"></div>
        <a class="dropdown__item" role="menuitem" href="<?= url('/notifications') ?>"><?= icon('inbox', 16) ?>View all notifications</a>
      </div>
    </div>

    <div class="dropdown" id="profile-dropdown" data-dropdown>
      <button type="button" class="profile-btn" id="profile-button" data-dropdown-button aria-haspopup="menu" aria-expanded="false" aria-controls="profile-menu">
        <?= avatar($currentUser->id, $currentUser->name, 'sm') ?>
        <span class="profile-btn__text">
          <span class="profile-btn__name"><?= e($currentUser->name) ?></span>
          <span class="profile-btn__role"><?= e($currentUser->role) ?></span>
        </span>
        <?= icon('chevron-down', 16, 'profile-btn__chevron') ?>
      </button>
      <div class="dropdown__menu" id="profile-menu" role="menu" hidden>
        <div class="dropdown__header">
          <?= avatar($currentUser->id, $currentUser->name, 'md') ?>
          <div>
            <p class="dropdown__name"><?= e($currentUser->name) ?></p>
            <p class="dropdown__email"><?= e($currentUser->email) ?></p>
            <?= role_badge($currentUser->role) ?>
          </div>
        </div>
        <a class="dropdown__item" role="menuitem" href="<?= url('/settings') ?>#profile"><?= icon('user', 16) ?>Profile settings</a>
        <a class="dropdown__item" role="menuitem" href="<?= url('/settings') ?>#preferences"><?= icon('settings', 16) ?>Preferences</a>
        <div class="dropdown__divider" role="separator"></div>
        <form method="post" action="<?= url('/logout') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="dropdown__item dropdown__item--danger" role="menuitem"><?= icon('logout', 16) ?>Log out</button>
        </form>
      </div>
    </div>
  </div>
</header>
