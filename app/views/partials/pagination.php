<?php
/**
 * Pagination links. Expects: $page, $pages, $total, $baseUrl, $query (optional).
 */
$query = $query ?? [];
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$total = (int) ($total ?? 0);
$baseUrl = $baseUrl ?? request()->path();
$link = static function (int $p) use ($baseUrl, $query): string {
    $q = array_merge($query, ['page' => $p]);
    return url($baseUrl) . '?' . http_build_query($q);
};
$window = 2;
$start = max(1, $page - $window);
$end = min($pages, $page + $window);
?>
<div class="pagination">
    <span>Showing page <strong><?= $page ?></strong> of <strong><?= $pages ?></strong> · <?= fmt_num($total) ?> record(s)</span>
    <?php if ($pages > 1): ?>
        <nav class="pagination-links" aria-label="Pagination">
            <a class="<?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e($link(max(1, $page - 1))) ?>" aria-label="Previous page">←</a>
            <?php if ($start > 1): ?><a href="<?= e($link(1)) ?>">1</a><?php if ($start > 2): ?><span class="is-disabled">…</span><?php endif; ?><?php endif; ?>
            <?php for ($p = $start; $p <= $end; $p++): ?>
                <?php if ($p === $page): ?><span class="is-current" aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= e($link($p)) ?>"><?= $p ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($end < $pages): ?><?php if ($end < $pages - 1): ?><span class="is-disabled">…</span><?php endif; ?><a href="<?= e($link($pages)) ?>"><?= $pages ?></a><?php endif; ?>
            <a class="<?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e($link(min($pages, $page + 1))) ?>" aria-label="Next page">→</a>
        </nav>
    <?php endif; ?>
</div>
