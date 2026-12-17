<?php
/**
 * All notifications of the signed-in user (newest first).
 * @var list<App\Models\Notification> $notifications @var int $limit
 */
use App\Models\Notification;

$icons = [Notification::TYPE_BUG_ASSIGNED => 'user-check', Notification::TYPE_STATUS_CHANGED => 'refresh',
          Notification::TYPE_NEW_COMMENT => 'message', Notification::TYPE_TEST => 'bell'];
$unread = count(array_filter($notifications, static fn ($n) => !$n->isRead));
?>
<div class="page-header">
  <div>
    <h2 class="page-header__title">Notifications</h2>
    <p class="page-header__subtitle">Assignments, status changes and comments on your bugs. Choose which ones you get in Settings.</p>
  </div>
  <div class="page-header__actions">
    <a class="btn btn--secondary" href="<?= url('/settings') ?>#notifications"><?= icon('settings', 16) ?>Preferences</a>
    <?php if ($unread): ?>
    <form method="post" action="<?= url('/notifications/read-all') ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--primary"><?= icon('check', 16) ?>Mark all as read</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<section class="card">
  <?php if (!$notifications): ?>
    <?= empty_state('No notifications yet', 'You will be notified here when a bug is assigned to you, changes status or gets a comment.', 'bell') ?>
  <?php else: ?>
  <ul class="notification-list" role="list">
    <?php foreach ($notifications as $n): ?>
    <li class="notification-row<?= $n->isRead ? '' : ' is-unread' ?>">
      <span class="notification-row__icon"><?= icon($icons[$n->type] ?? 'bell', 16) ?></span>
      <div class="notification-row__body">
        <?php if ($n->bugId): ?>
          <a class="notification-row__text" href="<?= url('/bugs/' . $n->bugId) ?>"><?= e($n->message) ?></a>
        <?php else: ?>
          <span class="notification-row__text"><?= e($n->message) ?></span>
        <?php endif; ?>
        <span class="notification-row__time"><?= time_html($n->createdAt) ?></span>
      </div>
      <?php if (!$n->isRead): ?>
      <form method="post" action="<?= url('/notifications/' . $n->id . '/read') ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--ghost btn--sm">Mark as read</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if (count($notifications) === $limit): ?>
    <p class="text-sm text-subtle notification-list__more">Showing your <?= $limit ?> most recent notifications.</p>
  <?php endif; ?>
  <?php endif; ?>
</section>
