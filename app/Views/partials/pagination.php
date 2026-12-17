<?php
/**
 * Page links that keep the current filters.
 * @var int $page  @var int $perPage  @var int $total  @var string $path  @var array $query
 */
$pages = (int) max(1, ceil($total / $perPage));
if ($pages <= 1) { return; }
$first = ($page - 1) * $perPage + 1;
$last = min($total, $page * $perPage);
$link = fn (int $p) => url($path, array_merge($query, ['page' => $p]));
?>
<nav class="pagination" aria-label="Pagination">
  <p class="pagination__info">Showing <?= $first ?>–<?= $last ?> of <?= $total ?></p>
  <div class="pagination__links">
    <?php if ($page > 1): ?><a class="btn btn--secondary btn--sm" href="<?= e($link($page - 1)) ?>" rel="prev">Previous</a><?php endif; ?>
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e($link($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($page < $pages): ?><a class="btn btn--secondary btn--sm" href="<?= e($link($page + 1)) ?>" rel="next">Next</a><?php endif; ?>
  </div>
</nav>
