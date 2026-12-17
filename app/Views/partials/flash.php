<?php
/**
 * Flash messages rendered as Phase I toasts. They work without JavaScript;
 * app.js adds the close button behaviour and auto-dismiss.
 */
use App\Core\Flash;

$icons = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
$messages = Flash::pull();
?>
<div class="toast-container" id="toast-container">
<?php foreach ($messages as $flash): ?>
  <div class="toast toast--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" data-flash>
    <span class="toast__icon"><?= icon($icons[$flash['type']] ?? 'info', 18) ?></span>
    <p class="toast__message"><?= e($flash['message']) ?></p>
    <button type="button" class="toast__close" aria-label="Dismiss notification"><?= icon('x', 16) ?></button>
  </div>
<?php endforeach; ?>
</div>
