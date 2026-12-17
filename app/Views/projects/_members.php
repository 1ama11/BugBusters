<?php
/** Overlapping member avatars (Phase I memberStackHTML). @var list<int> $memberIds @var array $usersById */
$members = array_values(array_filter(array_map(fn ($id) => $usersById[$id] ?? null, $memberIds)));
$max = 4;
?>
<?php if (!$members): ?>
  <span class="text-xs text-subtle">No members</span>
<?php else: ?>
  <div class="avatar-stack" aria-label="<?= count($members) ?> team members">
    <?php foreach (array_slice($members, 0, $max) as $m): ?><?= avatar($m->id, $m->name, 'sm') ?><?php endforeach; ?>
    <?php if (count($members) > $max): ?><span class="avatar-stack__more">+<?= count($members) - $max ?></span><?php endif; ?>
  </div>
<?php endif; ?>
