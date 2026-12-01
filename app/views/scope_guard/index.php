<?php
// app/views/scope_guard/index.php — ScopeGuard change-request list
//
// Provided by ScopeGuardController::index():
//   $stats, $requests, $total, $page, $pages, $projects, $isClient,
//   $search, $status, $projectId

$pageTitle = 'ScopeGuard';

$filterUrl = function (array $overrides = []) use ($status, $projectId, $search): string {
    $params = array_merge(
        ['status' => $status, 'project_id' => $projectId ?: null, 'search' => $search, 'page' => null],
        $overrides
    );
    if (($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return Auth::base('scope-guard' . ($params ? '?' . http_build_query($params) : ''));
};

$hasFilters = $search !== '' || $status !== '' || $projectId > 0;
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
            <?php require __DIR__ . '/_flash.php'; ?>

            <div class="module-header">
                <div class="module-title-group">
                    <h1>ScopeGuard</h1>
                    <p>
                        <?= $isClient
                            ? 'Request additional features and review the cost and time your freelancer estimates.'
                            : 'Review client change requests and send cost and time estimates for approval.' ?>
                    </p>
                </div>
                <?php if ($isClient): ?>
                <div class="module-actions">
                    <a href="<?= Auth::base('scope-guard/create' . ($projectId ? '?project_id=' . $projectId : '')) ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Change Request</span>
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Workflow summary -->
            <ol class="sg-steps">
                <li><span>1</span> Client submits request</li>
                <li><span>2</span> Freelancer reviews</li>
                <li><span>3</span> Freelancer estimates cost &amp; time</li>
                <li><span>4</span> Client approves or rejects</li>
                <li><span>5</span> Project budget &amp; deadline updated</li>
            </ol>

            <div class="stats-grid" style="margin-bottom:1.5rem;">
                <div class="stat-card">
                    <div class="stat-card-icon sg-icon-pending"><i class="bi bi-hourglass-split"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Pending Review</span>
                        <h3 class="stat-value"><?= number_format($stats['pending']) ?></h3>
                        <span class="stat-sub"><?= $isClient ? 'Waiting for an estimate' : 'Need your estimate' ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon sg-icon-estimated"><i class="bi bi-calculator"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Awaiting Decision</span>
                        <h3 class="stat-value"><?= number_format($stats['estimated']) ?></h3>
                        <span class="stat-sub"><?= $isClient ? 'Need your approval' : 'With the client' ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon sg-icon-approved"><i class="bi bi-check2-circle"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Approved</span>
                        <h3 class="stat-value"><?= number_format($stats['approved']) ?></h3>
                        <span class="stat-sub">+<?= ScopeRequest::formatMoney($stats['approved_cost']) ?> · +<?= number_format($stats['approved_days']) ?> days</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon sg-icon-rejected"><i class="bi bi-x-circle"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Rejected</span>
                        <h3 class="stat-value"><?= number_format($stats['rejected']) ?></h3>
                        <span class="stat-sub">No project changes</span>
                    </div>
                </div>
            </div>

            <div class="toolbar-card">
                <div class="filter-tabs" style="overflow-x:auto; max-width:100%;">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= $status === '' ? 'active' : '' ?>">
                        All <span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach (ScopeRequest::STATUSES as $key => $label): ?>
                        <a href="<?= $filterUrl(['status' => $key]) ?>" class="filter-tab <?= $status === $key ? 'active' : '' ?>">
                            <?= $label ?> <span class="tab-badge"><?= $stats[$key] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form method="GET" action="<?= Auth::base('scope-guard') ?>" class="search-box-form" style="margin-left:auto;">
                    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                    <?php if ($projects): ?>
                    <select name="project_id" class="form-select sg-project-filter" onchange="this.form.submit()" aria-label="Filter by project">
                        <option value="">All projects</option>
                        <?php foreach ($projects as $pr): ?>
                            <option value="<?= (int)$pr['id'] ?>" <?= $projectId === (int)$pr['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($pr['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" placeholder="Search requests or projects..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary" style="padding:0.5rem 0.75rem;" title="Reset filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$requests): ?>
                <div class="sg-empty">
                    <div class="sg-empty-icon"><i class="bi bi-shield-check"></i></div>
                    <h3>No change requests found</h3>
                    <p>
                        <?php if ($hasFilters): ?>
                            No requests match your filters.
                        <?php elseif ($isClient): ?>
                            Need something beyond the agreed scope? Submit a change request and get a cost and time estimate before any work starts.
                        <?php else: ?>
                            When a client requests additional work, it will appear here for you to estimate.
                        <?php endif; ?>
                    </p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary">Clear Filters</a>
                    <?php elseif ($isClient): ?>
                        <a href="<?= Auth::base('scope-guard/create') ?>" class="btn-action-primary">
                            <i class="bi bi-plus-lg"></i> Submit a Change Request
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="sg-table-container">
                    <table class="sg-table">
                        <thead>
                            <tr>
                                <th>Request</th>
                                <th>Project</th>
                                <th>Requested</th>
                                <th>Estimate</th>
                                <th>Status</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <?php
                                    $hasEstimate = $r['status'] !== 'pending';
                                    $needsMe     = $isClient ? $r['status'] === 'estimated' : $r['status'] === 'pending';
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= Auth::base('scope-guard/view?id=' . (int)$r['id']) ?>" class="sg-title-link">
                                            <?= htmlspecialchars($r['title']) ?>
                                        </a>
                                        <span class="sg-snippet"><?= htmlspecialchars($r['description']) ?></span>
                                    </td>
                                    <td>
                                        <a href="<?= Auth::base('projects/view?id=' . (int)$r['project_id']) ?>" class="sg-project-link">
                                            <i class="bi bi-folder2-open"></i> <?= htmlspecialchars($r['project_title']) ?>
                                        </a>
                                        <span class="sg-muted">Client: <?= htmlspecialchars($r['client_name']) ?></span>
                                    </td>
                                    <td>
                                        <span><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
                                        <span class="sg-muted">by <?= htmlspecialchars($r['requester_name']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($hasEstimate): ?>
                                            <span class="sg-estimate">+<?= ScopeRequest::formatMoney((float)$r['estimated_cost']) ?></span>
                                            <span class="sg-muted">+<?= (int)$r['estimated_days'] ?> days</span>
                                        <?php else: ?>
                                            <span class="sg-muted">Not estimated yet</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="sg-badge sg-badge-<?= htmlspecialchars($r['status']) ?>">
                                            <?= ScopeRequest::STATUSES[$r['status']] ?? htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="<?= Auth::base('scope-guard/view?id=' . (int)$r['id']) ?>"
                                           class="<?= $needsMe ? 'btn-action-primary' : 'btn-secondary' ?> sg-row-btn">
                                            <?php if (!$needsMe): ?>
                                                View
                                            <?php elseif ($isClient): ?>
                                                Review Estimate
                                            <?php else: ?>
                                                Estimate
                                            <?php endif; ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="sg-pagination" aria-label="Pagination">
                        <span class="sg-muted">
                            Showing <?= ($page - 1) * ScopeRequest::PER_PAGE + 1 ?>–<?= min($page * ScopeRequest::PER_PAGE, $total) ?> of <?= $total ?>
                        </span>
                        <div class="sg-pages">
                            <?php if ($page > 1): ?>
                                <a href="<?= $filterUrl(['page' => $page - 1]) ?>" class="btn-secondary"><i class="bi bi-chevron-left"></i></a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="<?= $filterUrl(['page' => $i]) ?>" class="sg-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $pages): ?>
                                <a href="<?= $filterUrl(['page' => $page + 1]) ?>" class="btn-secondary"><i class="bi bi-chevron-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
