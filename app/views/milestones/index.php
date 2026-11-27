<?php
// app/views/milestones/index.php — Project Milestones & Roadmap Directory

$currentStatus = $_GET['status'] ?? '';
$currentProject = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$searchQuery   = $_GET['search'] ?? '';
$viewMode      = in_array($_GET['view'] ?? '', ['roadmap', 'list'], true) ? $_GET['view'] : 'roadmap';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Helper to construct filter URLs while preserving active parameters
$filterUrl = function(array $overrides = []) use ($currentStatus, $currentProject, $searchQuery, $viewMode): string {
    $params = [
        'status'     => $currentStatus,
        'project_id' => $currentProject ?: null,
        'search'     => $searchQuery,
        'view'       => $viewMode,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $filtered = array_filter($params, fn($val) => $val !== null && $val !== '');
    return Auth::base('milestones' . (!empty($filtered) ? '?' . http_build_query($filtered) : ''));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milestones & Roadmap — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/milestones.css') ?>">
</head>
<body>

<div class="app-layout">
    <!-- Left Sidebar -->
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <!-- Flash Alerts -->
            <?php if ($flashSuccess): ?>
                <div class="flash-alert flash-alert-success" id="flashAlert">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?= htmlspecialchars($flashSuccess) ?></span>
                    </div>
                    <button type="button" class="flash-alert-close" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="flash-alert flash-alert-error" id="flashAlert">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($flashError) ?></span>
                    </div>
                    <button type="button" class="flash-alert-close" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Module Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <h1>Milestones & Roadmap</h1>
                    <p>Track high-level project phases, release gates, key client sign-offs, and deliverable targets.</p>
                </div>
                <div class="module-actions">
                    <!-- View Mode Switcher -->
                    <div class="view-mode-toggle">
                        <a href="<?= $filterUrl(['view' => 'roadmap']) ?>" class="view-btn <?= $viewMode === 'roadmap' ? 'active' : '' ?>" title="Roadmap Timeline View">
                            <i class="bi bi-diagram-3-fill"></i>
                            <span>Roadmap</span>
                        </a>
                        <a href="<?= $filterUrl(['view' => 'list']) ?>" class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" title="Table List View">
                            <i class="bi bi-list-task"></i>
                            <span>Table List</span>
                        </a>
                    </div>

                    <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                    <a href="<?= Auth::base('milestones/create' . ($currentProject ? '?project_id=' . $currentProject : '')) ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Milestone</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="stats-grid" style="margin-bottom: 1.5rem;">
                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(127, 171, 214, 0.15); color: #7FABD6;">
                        <i class="bi bi-flag-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Total Milestones</span>
                        <h3 class="stat-value"><?= number_format($stats['total']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['pending'] + $stats['in_progress']) ?> active</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(71, 184, 129, 0.15); color: #47B881;">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Achieved</span>
                        <h3 class="stat-value"><?= number_format($stats['completed']) ?></h3>
                        <span class="stat-sub"><?= $stats['completion_rate'] ?>% achievement rate</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(255, 242, 178, 0.5); color: #A88710;">
                        <i class="bi bi-play-circle-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">In Progress</span>
                        <h3 class="stat-value"><?= number_format($stats['in_progress']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['pending']) ?> scheduled pending</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(239, 68, 68, 0.12); color: #EF4444;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Overdue</span>
                        <h3 class="stat-value" style="<?= $stats['overdue'] > 0 ? 'color:#DC2626;' : '' ?>">
                            <?= number_format($stats['overdue']) ?>
                        </h3>
                        <span class="stat-sub"><?= number_format($stats['due_soon']) ?> due in next 7 days</span>
                    </div>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="toolbar-card">
                <!-- Status Filter Tabs -->
                <div class="filter-tabs" style="overflow-x: auto; max-width: 100%;">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= empty($currentStatus) ? 'active' : '' ?>">
                        All Milestones <span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach (Milestone::STATUSES as $stKey => $stLabel): ?>
                        <?php $cnt = $stats[$stKey] ?? 0; ?>
                        <a href="<?= $filterUrl(['status' => $stKey]) ?>" class="filter-tab <?= $currentStatus === $stKey ? 'active' : '' ?>">
                            <?= $stLabel ?> <span class="tab-badge"><?= $cnt ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-left:auto;">
                    <!-- Project Selector Dropdown -->
                    <?php if (!empty($projects)): ?>
                    <form method="GET" action="<?= Auth::base('milestones') ?>" style="margin:0;">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($searchQuery)): ?><input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <select name="project_id" class="form-control" style="padding:0.45rem 0.75rem; font-size:0.82rem; height:auto; width:auto;" onchange="this.form.submit()">
                            <option value="">All Projects</option>
                            <?php foreach ($projects as $pr): ?>
                                <option value="<?= $pr['id'] ?>" <?= $currentProject === (int)$pr['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pr['title']) ?> (<?= htmlspecialchars($pr['client_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php endif; ?>

                    <!-- Search Form -->
                    <form method="GET" action="<?= Auth::base('milestones') ?>" class="search-box-form">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($currentProject)): ?><input type="hidden" name="project_id" value="<?= $currentProject ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <div class="search-input-wrapper">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" placeholder="Search milestones or projects..." value="<?= htmlspecialchars($searchQuery) ?>">
                        </div>
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentProject)): ?>
                            <a href="<?= Auth::base('milestones?view=' . $viewMode) ?>" class="btn-secondary" style="padding:0.5rem 0.75rem;" title="Reset filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Content Area: Roadmap Timeline View or Table List View -->
            <?php if (empty($milestones)): ?>
                <div class="empty-state-card">
                    <div class="empty-icon-circle">
                        <i class="bi bi-flag"></i>
                    </div>
                    <h3>No milestones found</h3>
                    <p>
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentProject)): ?>
                            No milestones match your active search or filter criteria. Try clearing filters.
                        <?php else: ?>
                            Break down your project delivery schedule into key milestones to keep stakeholders aligned.
                        <?php endif; ?>
                    </p>
                    <div style="display:flex; gap:0.75rem; justify-content:center; margin-top:1rem;">
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentProject)): ?>
                            <a href="<?= Auth::base('milestones') ?>" class="btn-secondary">Clear Filters</a>
                        <?php else: ?>
                            <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                            <a href="<?= Auth::base('milestones/create') ?>" class="btn-action-primary">
                                <i class="bi bi-plus-lg"></i> Create First Milestone
                            </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($viewMode === 'roadmap'): ?>
                <!-- ── Roadmap Timeline View ────────────────────────────────── -->
                <div class="roadmap-container">
                    <?php foreach ($groupedMilestones as $pId => $group): ?>
                        <div class="roadmap-project-block">
                            <!-- Project Header -->
                            <div class="roadmap-project-header">
                                <div>
                                    <div class="roadmap-project-title">
                                        <i class="bi bi-folder2-open" style="color:var(--color-primary); font-size:1.15rem;"></i>
                                        <a href="<?= Auth::base('projects/view?id=' . $pId) ?>">
                                            <?= htmlspecialchars($group['project_title']) ?>
                                        </a>
                                        <span class="badge-project-status badge-proj-<?= htmlspecialchars($group['project_status']) ?>">
                                            <?= ucfirst(htmlspecialchars($group['project_status'])) ?>
                                        </span>
                                    </div>
                                    <div style="font-size:0.78rem; color:#64748B; margin-top:0.25rem;">
                                        Client: <strong><?= htmlspecialchars($group['client_name']) ?></strong>
                                        <?php if (!empty($group['client_company'])): ?>
                                            (<?= htmlspecialchars($group['client_company']) ?>)
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div style="display:flex; align-items:center; gap:1rem;">
                                    <div class="project-progress-wrap" style="min-width:120px;">
                                        <div class="project-progress-meta" style="font-size:0.75rem;">
                                            <span>Progress</span>
                                            <span><?= number_format($group['project_progress'], 0) ?>%</span>
                                        </div>
                                        <div class="progress-track" style="height:6px;">
                                            <div class="progress-fill" style="width: <?= min(100, max(0, $group['project_progress'])) ?>%;"></div>
                                        </div>
                                    </div>

                                    <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                    <a href="<?= Auth::base('milestones/create?project_id=' . $pId) ?>" class="btn-secondary" style="font-size:0.78rem; padding:0.28rem 0.65rem;">
                                        <i class="bi bi-plus-lg"></i> Add Milestone
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Vertical Milestones Track -->
                            <div class="roadmap-timeline-body">
                                <div class="timeline-track-wrap">
                                    <?php foreach ($group['milestones'] as $m): ?>
                                        <?php 
                                            $stKey = $m['status'] ?? 'pending';
                                            $isDone = ($stKey === 'completed');
                                            $isOverdue = (!empty($m['target_date']) && $m['target_date'] < date('Y-m-d') && !$isDone);
                                            $isDueSoon = (!empty($m['target_date']) && !$isOverdue && !$isDone && $m['target_date'] <= date('Y-m-d', strtotime('+7 days')));

                                            $effectiveStatus = $isOverdue ? 'overdue' : $stKey;

                                            // Countdown calculation
                                            if (!empty($m['target_date'])) {
                                                $dObj = new DateTime($m['target_date']);
                                                $now = new DateTime();
                                                $diff = $now->diff($dObj);
                                                if ($isOverdue) {
                                                    $chipText = 'Overdue by ' . $diff->days . 'd';
                                                    $chipClass = 'deadline-chip-overdue';
                                                    $chipIcon = 'bi-exclamation-octagon-fill';
                                                } elseif ($isDueSoon) {
                                                    $chipText = 'Due in ' . $diff->days . 'd';
                                                    $chipClass = 'deadline-chip-soon';
                                                    $chipIcon = 'bi-clock-fill';
                                                } elseif ($isDone) {
                                                    $chipText = 'Achieved';
                                                    $chipClass = 'deadline-chip-completed';
                                                    $chipIcon = 'bi-check-circle-fill';
                                                } else {
                                                    $chipText = date('M j, Y', strtotime($m['target_date']));
                                                    $chipClass = '';
                                                    $chipIcon = 'bi-calendar3';
                                                }
                                            } else {
                                                $chipText = 'No target date';
                                                $chipClass = '';
                                                $chipIcon = 'bi-calendar';
                                            }
                                        ?>
                                        <div class="timeline-item <?= $effectiveStatus ?>">
                                            <div class="timeline-dot">
                                                <?php if ($isDone): ?>
                                                    <i class="bi bi-check-lg"></i>
                                                <?php elseif ($isOverdue): ?>
                                                    <i class="bi bi-exclamation"></i>
                                                <?php elseif ($stKey === 'in_progress'): ?>
                                                    <i class="bi bi-play-fill"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-circle"></i>
                                                <?php endif; ?>
                                            </div>

                                            <div class="timeline-card">
                                                <div class="timeline-card-header">
                                                    <div style="display:flex; align-items:center; gap:0.65rem;">
                                                        <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                                        <form method="POST" action="<?= Auth::base('milestones/toggle') ?>" style="margin:0;">
                                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                            <input type="hidden" name="redirect" value="milestones?view=roadmap">
                                                            <button type="submit" class="ms-toggle-btn <?= $isDone ? 'checked' : '' ?>" title="<?= $isDone ? 'Mark Incomplete' : 'Cycle Status' ?>">
                                                                <i class="bi bi-check-lg"></i>
                                                            </button>
                                                        </form>
                                                        <?php endif; ?>

                                                        <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="timeline-milestone-title" style="<?= $isDone ? 'text-decoration:line-through; color:#94A3B8;' : '' ?>">
                                                            <?= htmlspecialchars($m['title']) ?>
                                                        </a>
                                                    </div>

                                                    <span class="badge-milestone-status badge-ms-<?= $effectiveStatus ?>">
                                                        <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                                        <?= Milestone::STATUSES[$effectiveStatus] ?? ucfirst($effectiveStatus) ?>
                                                    </span>
                                                </div>

                                                <?php if (!empty($m['description'])): ?>
                                                    <p class="ms-desc-snippet" style="margin:0; font-size:0.83rem; line-height:1.5; color:#475569;">
                                                        <?= htmlspecialchars($m['description']) ?>
                                                    </p>
                                                <?php endif; ?>

                                                <div class="timeline-card-meta">
                                                    <span class="deadline-chip <?= $chipClass ?>">
                                                        <i class="bi <?= $chipIcon ?>"></i>
                                                        <span><?= $chipText ?></span>
                                                    </span>

                                                    <div class="row-actions-group">
                                                        <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="btn-icon-sm btn-icon-view" title="View Milestone Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                                        <a href="<?= Auth::base('milestones/edit?id=' . $m['id']) ?>" class="btn-icon-sm btn-icon-edit" title="Edit Milestone">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <form method="POST" action="<?= Auth::base('milestones/delete') ?>" style="display:inline; margin:0;"
                                                              onsubmit="return confirm('Delete milestone \'<?= htmlspecialchars(addslashes($m['title'])) ?>\'?');">
                                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                            <button type="submit" class="btn-icon-sm btn-delete" title="Delete Milestone">
                                                                <i class="bi bi-trash3"></i>
                                                            </button>
                                                        </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <!-- ── Table List View ──────────────────────────────────────── -->
                <div class="milestone-table-container">
                    <table class="milestone-table">
                        <thead>
                            <tr>
                                <th style="width: 36px;"></th>
                                <th>Milestone & Deliverable</th>
                                <th>Project & Client</th>
                                <th>Target Date</th>
                                <th>Status</th>
                                <th>Completed At</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($milestones as $m): ?>
                                <?php 
                                    $stKey = $m['status'] ?? 'pending';
                                    $isDone = ($stKey === 'completed');
                                    $isOverdue = (!empty($m['target_date']) && $m['target_date'] < date('Y-m-d') && !$isDone);
                                    $isDueSoon = (!empty($m['target_date']) && !$isOverdue && !$isDone && $m['target_date'] <= date('Y-m-d', strtotime('+7 days')));
                                    $effectiveStatus = $isOverdue ? 'overdue' : $stKey;

                                    if (!empty($m['target_date'])) {
                                        $dObj = new DateTime($m['target_date']);
                                        $now = new DateTime();
                                        $diff = $now->diff($dObj);
                                        if ($isOverdue) {
                                            $chipText = 'Overdue by ' . $diff->days . 'd';
                                            $chipClass = 'deadline-chip-overdue';
                                            $chipIcon = 'bi-exclamation-octagon-fill';
                                        } elseif ($isDueSoon) {
                                            $chipText = 'Due in ' . $diff->days . 'd';
                                            $chipClass = 'deadline-chip-soon';
                                            $chipIcon = 'bi-clock-fill';
                                        } elseif ($isDone) {
                                            $chipText = 'Achieved';
                                            $chipClass = 'deadline-chip-completed';
                                            $chipIcon = 'bi-check-circle-fill';
                                        } else {
                                            $chipText = date('M j, Y', strtotime($m['target_date']));
                                            $chipClass = '';
                                            $chipIcon = 'bi-calendar3';
                                        }
                                    } else {
                                        $chipText = 'Open';
                                        $chipClass = '';
                                        $chipIcon = 'bi-calendar';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                        <form method="POST" action="<?= Auth::base('milestones/toggle') ?>" style="margin:0;">
                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                            <input type="hidden" name="redirect" value="milestones?view=list">
                                            <button type="submit" class="ms-toggle-btn <?= $isDone ? 'checked' : '' ?>" title="<?= $isDone ? 'Mark Incomplete' : 'Cycle Status' ?>">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="ms-identity-cell">
                                            <div class="ms-avatar">
                                                <i class="bi bi-flag-fill"></i>
                                            </div>
                                            <div class="ms-name-group">
                                                <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="ms-name-link" style="<?= $isDone ? 'text-decoration:line-through; color:#94A3B8;' : '' ?>">
                                                    <?= htmlspecialchars($m['title']) ?>
                                                </a>
                                                <?php if (!empty($m['description'])): ?>
                                                    <span class="ms-desc-snippet"><?= htmlspecialchars($m['description']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <a href="<?= Auth::base('projects/view?id=' . $m['project_id']) ?>" style="font-weight:600; color:var(--color-text); text-decoration:none;">
                                                <i class="bi bi-folder2-open" style="color:var(--color-primary); font-size:0.85rem; margin-right:3px;"></i>
                                                <?= htmlspecialchars($m['project_title']) ?>
                                            </a>
                                        </div>
                                        <span style="font-size:0.75rem; color:var(--color-muted);">
                                            Client: <?= htmlspecialchars($m['client_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="deadline-chip <?= $chipClass ?>">
                                            <i class="bi <?= $chipIcon ?>"></i>
                                            <span><?= $chipText ?></span>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-milestone-status badge-ms-<?= $effectiveStatus ?>">
                                            <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                            <?= Milestone::STATUSES[$effectiveStatus] ?? ucfirst($effectiveStatus) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-size:0.8rem; color:#64748B;">
                                            <?= !empty($m['completed_at']) ? date('M j, Y', strtotime($m['completed_at'])) : '&mdash;' ?>
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="row-actions-group" style="justify-content: flex-end;">
                                            <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="btn-icon-sm btn-icon-view" title="View Milestone">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                            <a href="<?= Auth::base('milestones/edit?id=' . $m['id']) ?>" class="btn-icon-sm btn-icon-edit" title="Edit Milestone">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="<?= Auth::base('milestones/delete') ?>" style="display:inline; margin:0;"
                                                  onsubmit="return confirm('Permanently delete milestone \'<?= htmlspecialchars(addslashes($m['title'])) ?>\'?');">
                                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <button type="submit" class="btn-icon-sm btn-delete" title="Delete Milestone">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

</body>
</html>
