<?php
// app/views/scope_guard/index.php — ScopeGuard dashboard and change-request list
//
// Provided by ScopeGuardController::index():
//   $stats, $requests, $total, $page, $pages, $projects, $isClient,
//   $search, $status, $sort, $projectId

$pageTitle = 'ScopeGuard';

$filterUrl = function (array $overrides = []) use ($status, $projectId, $search, $sort): string {
    $params = array_merge(
        ['status' => $status, 'project_id' => $projectId ?: null, 'search' => $search,
         'sort' => $sort === 'newest' ? null : $sort, 'page' => null],
        $overrides
    );
    if (($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return Auth::base('scope-guard' . ($params ? '?' . http_build_query($params) : ''));
};

$hasFilters = $search !== '' || $status !== '' || $projectId > 0;

$statCards = [
    'pending'   => ['bi-hourglass-split', $isClient ? 'Waiting for an estimate' : 'Need your estimate'],
    'estimated' => ['bi-calculator',      $isClient ? 'Need your decision' : 'Waiting on the client'],
    'approved'  => ['bi-check2-circle',   'Budget & deadline updated'],
    'rejected'  => ['bi-x-circle',        'Project left unchanged'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/_head.php'; ?>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <section class="sg-hero" aria-labelledby="sgTitle">
                <div class="sg-hero-top">
                    <div class="sg-hero-copy">
                        <span class="sg-eyebrow"><i class="bi bi-shield-check"></i> Scope protection</span>
                        <h1 id="sgTitle">ScopeGuard</h1>
                        <p>
                            <?= $isClient
                                ? 'Request additional features and approve the extra cost and time before any work starts.'
                                : 'Review client change requests and send cost and time estimates for their approval.' ?>
                        </p>
                        <?php if ($isClient): ?>
                            <a href="<?= Auth::base('scope-guard/create' . ($projectId ? '?project_id=' . $projectId : '')) ?>" class="btn-action-primary sg-hero-cta">
                                <i class="bi bi-plus-lg"></i>
                                <span>New Change Request</span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="sg-impact">
                        <span class="sg-impact-label">Approved scope added</span>
                        <strong class="sg-impact-value">+<?= ScopeRequest::formatMoney($stats['approved_cost']) ?></strong>
                        <span class="sg-impact-sub">
                            <i class="bi bi-calendar-plus"></i> +<?= number_format($stats['approved_days']) ?> days
                            · <?= number_format($stats['approved']) ?> approved change<?= (int)$stats['approved'] === 1 ? '' : 's' ?>
                        </span>
                    </div>
                </div>

                <nav class="sg-rail" aria-label="Requests by stage">
                    <?php $railSteps = ['pending' => 'Steps 1–2', 'estimated' => 'Steps 3–4', 'approved' => 'Step 5 · approved', 'rejected' => 'Step 5 · rejected']; ?>
                    <?php foreach ($statCards as $key => [$icon, $sub]): ?>
                        <a href="<?= $filterUrl(['status' => $key]) ?>" class="sg-station sg-station-<?= $key ?> <?= $status === $key ? 'is-active' : '' ?>"
                           <?= $status === $key ? 'aria-current="page"' : '' ?>>
                            <span class="sg-node"><i class="bi <?= $icon ?>"></i></span>
                            <span class="sg-station-step"><?= $railSteps[$key] ?></span>
                            <span class="stat-label"><?= ScopeRequest::STATUSES[$key] ?></span>
                            <h3 class="stat-value"><?= number_format($stats[$key]) ?></h3>
                            <span class="sg-station-sub"><?= htmlspecialchars($sub) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </section>

            <div class="toolbar-card sg-toolbar">
                <?php /* status filtering lives on the rail stations above */ ?>
                <div class="sg-list-head">
                    <h2><?= $status !== '' ? ScopeRequest::STATUSES[$status] : 'All requests' ?> <span><?= $total ?></span></h2>
                    <?php if ($status !== ''): ?>
                        <a href="<?= $filterUrl(['status' => '']) ?>" class="sg-show-all">Show all <?= $stats['total'] ?> <i class="bi bi-arrow-right"></i></a>
                    <?php endif; ?>
                </div>

                <form method="GET" action="<?= Auth::base('scope-guard') ?>" class="sg-filter-form">
                    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" aria-label="Search"
                               placeholder="Search project, request or client..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <?php if ($projects): ?>
                    <select name="project_id" class="form-select" aria-label="Filter by project" data-autosubmit>
                        <option value="">All projects</option>
                        <?php foreach ($projects as $pr): ?>
                            <option value="<?= (int)$pr['id'] ?>" <?= $projectId === (int)$pr['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($pr['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                    <select name="sort" class="form-select" aria-label="Sort" data-autosubmit>
                        <?php foreach (ScopeRequest::SORTS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-secondary" title="Search"><i class="bi bi-search"></i></button>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary" title="Reset filters"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$requests): ?>
                <div class="sg-empty">
                    <div class="sg-empty-icon"><i class="bi bi-shield-check"></i></div>
                    <h3><?= $hasFilters ? 'No matching requests' : 'No change requests yet' ?></h3>
                    <p>
                        <?php if ($hasFilters): ?>
                            No requests match your search or filters.
                        <?php elseif ($isClient): ?>
                            Need something beyond the agreed scope? Submit a change request and get a cost and time estimate before any work starts.
                        <?php else: ?>
                            When a client requests additional work on one of your projects, it will appear here for you to estimate.
                        <?php endif; ?>
                    </p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary">Clear Filters</a>
                    <?php elseif ($isClient): ?>
                        <a href="<?= Auth::base('scope-guard/create') ?>" class="btn-action-primary">
                            <i class="bi bi-plus-lg"></i> <span>Submit a Change Request</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="sg-table-container">
                    <table class="sg-table">
                        <thead>
                            <tr>
                                <th scope="col">Request</th>
                                <th scope="col">Project &amp; Client</th>
                                <th scope="col">Submitted</th>
                                <th scope="col">Estimate</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="sg-col-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <?php
                                    $rid  = (int)$r['id'];
                                    $rUrl = Auth::base('scope-guard/view?id=' . $rid);
                                    if ($isClient && $r['status'] === 'estimated') {
                                        [$actionLabel, $actionUrl, $actionClass] = ['Review Estimate', Auth::base('scope-guard/review?id=' . $rid), 'btn-action-primary'];
                                    } elseif (!$isClient && $r['status'] === 'pending') {
                                        [$actionLabel, $actionUrl, $actionClass] = ['Review Request', $rUrl . '#estimate', 'btn-action-primary'];
                                    } else {
                                        [$actionLabel, $actionUrl, $actionClass] = ['View', $rUrl, 'btn-secondary'];
                                    }
                                ?>
                                <tr class="sg-row sg-row-<?= htmlspecialchars($r['status']) ?>">
                                    <td data-label="Request">
                                        <a href="<?= $rUrl ?>" class="sg-title-link"><?= htmlspecialchars($r['title']) ?></a>
                                        <span class="sg-muted">
                                            #<?= $rid ?>
                                            <?php if ($r['attachment_file_id']): ?>· <i class="bi bi-paperclip" title="Has attachment"></i><?php endif; ?>
                                        </span>
                                    </td>
                                    <td data-label="Project">
                                        <a href="<?= Auth::base('projects/view?id=' . (int)$r['project_id']) ?>" class="sg-project-link">
                                            <i class="bi bi-folder2-open"></i> <?= htmlspecialchars($r['project_title']) ?>
                                        </a>
                                        <span class="sg-muted"><?= htmlspecialchars($r['client_name']) ?></span>
                                    </td>
                                    <td data-label="Submitted">
                                        <span><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
                                        <span class="sg-muted">by <?= htmlspecialchars($r['requester_name']) ?></span>
                                    </td>
                                    <td data-label="Estimate">
                                        <?php if ($r['status'] !== 'pending'): ?>
                                            <span class="sg-stamp">
                                                <span class="sg-estimate">+<?= ScopeRequest::formatMoney((float)$r['estimated_cost']) ?></span>
                                                <span class="sg-stamp-days">+<?= (int)$r['estimated_days'] ?> days</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="sg-stamp sg-stamp-empty">Not estimated yet</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="sg-badge sg-badge-<?= htmlspecialchars($r['status']) ?>">
                                            <?= ScopeRequest::STATUSES[$r['status']] ?? htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td class="sg-col-action">
                                        <a href="<?= $actionUrl ?>" class="<?= $actionClass ?> sg-row-btn"><?= $actionLabel ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <nav class="sg-pagination" aria-label="Pagination">
                    <span class="sg-muted">
                        Showing <?= ($page - 1) * ScopeRequest::PER_PAGE + 1 ?>–<?= min($page * ScopeRequest::PER_PAGE, $total) ?> of <?= $total ?>
                    </span>
                    <?php if ($pages > 1): ?>
                        <div class="sg-pages">
                            <?php if ($page > 1): ?>
                                <a href="<?= $filterUrl(['page' => $page - 1]) ?>" class="btn-secondary" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="<?= $filterUrl(['page' => $i]) ?>" class="sg-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $pages): ?>
                                <a href="<?= $filterUrl(['page' => $page + 1]) ?>" class="btn-secondary" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
