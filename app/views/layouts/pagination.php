<?php
// app/views/layouts/pagination.php — "Showing x–y of n" + page links under a list.
// Expects $pager from PaginatedList::paginate() (or null to render nothing).
// Links are query-only ("?…&page=N"), so every current search/filter/sort/view parameter is kept.
if (empty($pager) || $pager['total'] === 0) {
    return;
}
$pgPage  = $pager['page'];
$pgPages = $pager['pages'];
$pgHref  = fn(int $n): string => '?' . htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $n])));
$pgNums  = array_filter(range(1, $pgPages), fn($n) => $n === 1 || $n === $pgPages || abs($n - $pgPage) <= 1);
?>
<nav class="pager" aria-label="Pagination">
    <span class="pager-info">
        Showing <?= ($pgPage - 1) * $pager['per'] + 1 ?>–<?= min($pgPage * $pager['per'], $pager['total']) ?> of <?= $pager['total'] ?>
    </span>
    <?php if ($pgPages > 1): ?>
        <div class="pager-pages">
            <?php if ($pgPage > 1): ?>
                <a href="<?= $pgHref($pgPage - 1) ?>" class="pager-link" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
            <?php endif; ?>
            <?php $pgPrev = 0; foreach ($pgNums as $n): ?>
                <?php if ($n - $pgPrev > 1): ?><span class="pager-gap" aria-hidden="true">…</span><?php endif; ?>
                <a href="<?= $pgHref($n) ?>" class="pager-link <?= $n === $pgPage ? 'active' : '' ?>"<?= $n === $pgPage ? ' aria-current="page"' : '' ?>><?= $n ?></a>
            <?php $pgPrev = $n; endforeach; ?>
            <?php if ($pgPage < $pgPages): ?>
                <a href="<?= $pgHref($pgPage + 1) ?>" class="pager-link" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</nav>
