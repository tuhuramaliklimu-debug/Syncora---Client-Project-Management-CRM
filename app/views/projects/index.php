<?php
// app/views/projects/index.php — Projects Directory with Executive Matrix Dashboard & Refined Table List View

$currentStatus = $_GET['status'] ?? '';
$currentClient = !empty($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
$searchQuery   = $_GET['search'] ?? '';
$viewMode      = in_array($_GET['view'] ?? '', ['grid', 'list'], true) ? $_GET['view'] : 'list';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Total for distribution bar
$totalProjects = max(1, $stats['total']);
$pctPlanning   = round(($stats['planning'] / $totalProjects) * 100, 1);
$pctInProgress = round(($stats['in_progress'] / $totalProjects) * 100, 1);
$pctReview     = round(($stats['review'] / $totalProjects) * 100, 1);
$pctCompleted  = round(($stats['completed'] / $totalProjects) * 100, 1);

// Helper to construct filter URLs while preserving active filters
$filterUrl = function(array $overrides = []) use ($currentStatus, $currentClient, $searchQuery, $viewMode): string {
    $params = [
        'status'    => $currentStatus,
        'client_id' => $currentClient ?: null,
        'search'    => $searchQuery,
        'view'      => $viewMode,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $filtered = array_filter($params, fn($val) => $val !== null && $val !== '');
    return Auth::base('projects' . (!empty($filtered) ? '?' . http_build_query($filtered) : ''));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects Dashboard — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>">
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
                    <h1>Project Management</h1>
                    <p>Live execution workspace, milestone tracking, budget utilization, and deliverable workflows.</p>
                </div>
                <div class="module-actions">
                    <!-- View Mode Switcher -->
                    <div class="view-mode-toggle">
                        <a href="<?= $filterUrl(['view' => 'list']) ?>" class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" title="Table List View">
                            <i class="bi bi-list-task"></i>
                            <span>Table List</span>
                        </a>
                        <a href="<?= $filterUrl(['view' => 'grid']) ?>" class="view-btn <?= $viewMode === 'grid' ? 'active' : '' ?>" title="Grid Cards View">
                            <i class="bi bi-grid-fill"></i>
                            <span>Grid Cards</span>
                        </a>
                    </div>

                    <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                    <a href="<?= Auth::base('projects/create' . ($currentClient ? '?client_id=' . $currentClient : '')) ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Project</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── Executive Project Matrix Dashboard ─────────────────────── -->
            <div class="matrix-dashboard-container">
                <!-- 4 Performance Matrix Cards -->
                <div class="matrix-grid">
                    <!-- 1. Portfolio Workload -->
                    <div class="matrix-card matrix-card-workload">
                        <div>
                            <div class="matrix-card-header">
                                <span class="matrix-card-title">Active Portfolio</span>
                                <div class="matrix-card-icon matrix-icon-blue">
                                    <i class="bi bi-folder2-open"></i>
                                </div>
                            </div>
                            <div class="matrix-card-value"><?= number_format($stats['active']) ?></div>
                        </div>
                        <div class="matrix-card-sub">
                            <span><?= number_format($stats['total']) ?> total projects &bull; <?= number_format($stats['completed']) ?> completed</span>
                        </div>
                    </div>

                    <!-- 2. Execution Velocity -->
                    <div class="matrix-card matrix-card-velocity">
                        <div>
                            <div class="matrix-card-header">
                                <span class="matrix-card-title">Execution Velocity</span>
                                <div class="matrix-card-icon matrix-icon-green">
                                    <i class="bi bi-lightning-charge-fill"></i>
                                </div>
                            </div>
                            <div class="matrix-card-value"><?= $stats['avg_progress'] ?>%</div>
                        </div>
                        <div class="matrix-card-sub">
                            <i class="bi bi-check2-circle" style="color:#059669;"></i>
                            <span><?= number_format($stats['completed_tasks']) ?> / <?= number_format($stats['total_tasks']) ?> deliverables done</span>
                        </div>
                    </div>

                    <!-- 3. Financial & Budget Pipeline -->
                    <div class="matrix-card matrix-card-financial">
                        <div>
                            <div class="matrix-card-header">
                                <span class="matrix-card-title">Active Budget</span>
                                <div class="matrix-card-icon matrix-icon-amber">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                            </div>
                            <div class="matrix-card-value"><?= Money::format((float)$stats['active_budget']) ?></div>
                        </div>
                        <div class="matrix-card-sub">
                            <span><?= Money::format((float)$stats['total_budget']) ?> total committed volume</span>
                        </div>
                    </div>

                    <!-- 4. Delivery Schedule Health -->
                    <div class="matrix-card matrix-card-health">
                        <div>
                            <div class="matrix-card-header">
                                <span class="matrix-card-title">Timeline Health</span>
                                <div class="matrix-card-icon matrix-icon-purple">
                                    <i class="bi bi-activity"></i>
                                </div>
                            </div>
                            <div class="matrix-card-value" style="font-size:1.35rem; display:flex; align-items:center; gap:0.5rem;">
                                <span class="matrix-health-badge <?= $stats['health_class'] ?>">
                                    <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                    <?= $stats['health_status'] ?>
                                </span>
                            </div>
                        </div>
                        <div class="matrix-card-sub">
                            <span style="<?= $stats['overdue'] > 0 ? 'color:#DC2626; font-weight:600;' : '' ?>">
                                <?= number_format($stats['overdue']) ?> overdue
                            </span>
                            &bull; 
                            <span style="<?= $stats['due_soon'] > 0 ? 'color:#D97706; font-weight:600;' : '' ?>">
                                <?= number_format($stats['due_soon']) ?> due soon
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Visual Multi-Stage Pipeline Distribution Bar -->
                <?php if ($stats['total'] > 0): ?>
                <div class="matrix-distribution-card">
                    <div class="matrix-dist-header">
                        <span>Project Stage Distribution</span>
                        <span><?= $stats['total'] ?> Total Workspaces</span>
                    </div>
                    <div class="matrix-dist-track" title="Planning: <?= $pctPlanning ?>% | In Progress: <?= $pctInProgress ?>% | Review: <?= $pctReview ?>% | Completed: <?= $pctCompleted ?>%">
                        <?php if ($stats['planning'] > 0): ?>
                            <div class="dist-seg dist-seg-planning" style="width: <?= $pctPlanning ?>%;"></div>
                        <?php endif; ?>
                        <?php if ($stats['in_progress'] > 0): ?>
                            <div class="dist-seg dist-seg-in_progress" style="width: <?= $pctInProgress ?>%;"></div>
                        <?php endif; ?>
                        <?php if ($stats['review'] > 0): ?>
                            <div class="dist-seg dist-seg-review" style="width: <?= $pctReview ?>%;"></div>
                        <?php endif; ?>
                        <?php if ($stats['completed'] > 0): ?>
                            <div class="dist-seg dist-seg-completed" style="width: <?= $pctCompleted ?>%;"></div>
                        <?php endif; ?>
                    </div>
                    <div class="matrix-dist-legend">
                        <div class="legend-item">
                            <span class="legend-dot" style="background:#94A3B8;"></span>
                            <span>Planning: <strong><?= $stats['planning'] ?></strong> (<?= $pctPlanning ?>%)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-dot" style="background:#3B82F6;"></span>
                            <span>In Progress: <strong><?= $stats['in_progress'] ?></strong> (<?= $pctInProgress ?>%)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-dot" style="background:#F59E0B;"></span>
                            <span>Review: <strong><?= $stats['review'] ?></strong> (<?= $pctReview ?>%)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-dot" style="background:#10B981;"></span>
                            <span>Completed: <strong><?= $stats['completed'] ?></strong> (<?= $pctCompleted ?>%)</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── Filter & Search Toolbar ────────────────────────────────── -->
            <div class="toolbar-card">
                <!-- Status Filter Tabs -->
                <div class="filter-tabs" style="overflow-x: auto; max-width: 100%;">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= empty($currentStatus) ? 'active' : '' ?>">
                        All Projects <span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach (Project::STATUSES as $stKey => $stLabel): ?>
                        <?php $cnt = $stats[$stKey] ?? 0; ?>
                        <a href="<?= $filterUrl(['status' => $stKey]) ?>" class="filter-tab <?= $currentStatus === $stKey ? 'active' : '' ?>">
                            <?= $stLabel ?> <span class="tab-badge"><?= $cnt ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-left:auto;">
                    <!-- Client Selector Dropdown -->
                    <?php if (!empty($clients)): ?>
                    <form method="GET" action="<?= Auth::base('projects') ?>" style="margin:0;">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($searchQuery)): ?><input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <select name="client_id" class="form-select" style="padding:0.45rem 0.75rem; font-size:0.82rem; height:auto; width:auto;" onchange="this.form.submit()">
                            <option value="">All Clients</option>
                            <?php foreach ($clients as $cl): ?>
                                <option value="<?= $cl['id'] ?>" <?= $currentClient === (int)$cl['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cl['name']) ?> <?= !empty($cl['company_name']) ? '(' . htmlspecialchars($cl['company_name']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php endif; ?>

                    <!-- Search Form -->
                    <form method="GET" action="<?= Auth::base('projects') ?>" class="search-box-form">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($currentClient)): ?><input type="hidden" name="client_id" value="<?= $currentClient ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <div class="search-input-wrapper">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" placeholder="Search project title, client, scope..." value="<?= htmlspecialchars($searchQuery) ?>">
                        </div>
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentClient)): ?>
                            <a href="<?= Auth::base('projects?view=' . $viewMode) ?>" class="btn-secondary" style="padding:0.5rem 0.75rem;" title="Reset filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- ── Content Area: Upgraded Table List View or Grid Cards ───── -->
            <?php if (empty($projects)): ?>
                <div class="empty-state-card">
                    <div class="empty-icon-circle">
                        <i class="bi bi-folder2-open"></i>
                    </div>
                    <h3>No projects found</h3>
                    <p>
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentClient)): ?>
                            No projects match your active search or filter criteria. Try clearing filters.
                        <?php else: ?>
                            Get started by creating your first project to organize tasks, track milestones, and manage billable delivery.
                        <?php endif; ?>
                    </p>
                    <div style="display:flex; gap:0.75rem; justify-content:center; margin-top:1rem;">
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentClient)): ?>
                            <a href="<?= Auth::base('projects') ?>" class="btn-secondary">Clear Filters</a>
                        <?php else: ?>
                            <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                            <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary">
                                <i class="bi bi-plus-lg"></i> Create First Project
                            </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($viewMode === 'list'): ?>
                <!-- ── Upgraded Table List View ────────────────────────────── -->
                <div class="project-table-container">
                    <table class="project-table">
                        <thead>
                            <tr>
                                <th>Project & Client</th>
                                <th>Stage</th>
                                <th style="min-width: 160px;">Progress</th>
                                <th>Budget & Invoiced</th>
                                <th>Timeline & Deadline</th>
                                <th>Tasks</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $p): ?>
                                <?php 
                                    $statusKey = $p['status'] ?? 'planning';
                                    $statusLabel = Project::STATUSES[$statusKey] ?? ucfirst($statusKey);
                                    $progress = (float)($p['progress'] ?? 0);
                                    $budget = (float)($p['budget'] ?? 0);
                                    $invoiced = (float)($p['total_invoiced'] ?? 0);
                                    $totalTasks = (int)$p['total_tasks'];
                                    $completedTasks = (int)$p['completed_tasks'];

                                    // Deadline state
                                    $isCompleted = ($statusKey === 'completed');
                                    $isOverdue = (!empty($p['deadline']) && $p['deadline'] < date('Y-m-d') && !$isCompleted);
                                    $isDueSoon = (!empty($p['deadline']) && !$isOverdue && !$isCompleted && $p['deadline'] <= date('Y-m-d', strtotime('+7 days')));

                                    if (!empty($p['deadline'])) {
                                        $dObj = new DateTime($p['deadline']);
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
                                        } elseif ($isCompleted) {
                                            $chipText = 'Completed';
                                            $chipClass = 'deadline-chip-completed';
                                            $chipIcon = 'bi-check-circle-fill';
                                        } else {
                                            $chipText = date('M j, Y', strtotime($p['deadline']));
                                            $chipClass = '';
                                            $chipIcon = 'bi-calendar3';
                                        }
                                    } else {
                                        $chipText = 'Open timeline';
                                        $chipClass = '';
                                        $chipIcon = 'bi-calendar';
                                    }

                                    $fillClass = ($progress >= 100 || $isCompleted) ? 'progress-fill-complete' : ($statusKey === 'review' ? 'progress-fill-review' : '');
                                ?>
                                <tr>
                                    <!-- 1. Project & Client Identity -->
                                    <td>
                                        <div class="proj-identity-cell">
                                            <div class="proj-avatar">
                                                <i class="bi bi-folder2-open"></i>
                                            </div>
                                            <div class="proj-name-group">
                                                <a href="<?= Auth::base('projects/view?id=' . $p['id']) ?>" class="proj-name-link">
                                                    <?= htmlspecialchars($p['title']) ?>
                                                </a>
                                                <a href="<?= Auth::base('clients/view?id=' . $p['client_id']) ?>" class="proj-client-tag">
                                                    <i class="bi bi-building"></i>
                                                    <span><?= htmlspecialchars($p['client_name']) ?></span>
                                                    <?php if (!empty($p['client_company'])): ?>
                                                        <span style="color:#94A3B8;">&bull; <?= htmlspecialchars($p['client_company']) ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 2. Status Badge -->
                                    <td>
                                        <span class="badge-project-status badge-proj-<?= $statusKey ?>">
                                            <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                            <?= $statusLabel ?>
                                        </span>
                                    </td>

                                    <!-- 3. Visual Progress Bar -->
                                    <td>
                                        <div class="project-progress-wrap">
                                            <div class="project-progress-meta">
                                                <span><?= number_format($progress, 0) ?>%</span>
                                                <span style="font-size:0.74rem; color:#64748B;"><?= $completedTasks ?>/<?= $totalTasks ?> tasks</span>
                                            </div>
                                            <div class="progress-track">
                                                <div class="progress-fill <?= $fillClass ?>" style="width: <?= min(100, max(0, $progress)) ?>%;"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 4. Budget & Financials -->
                                    <td>
                                        <div class="proj-budget-cell">
                                            <span class="proj-budget-val"><?= Money::format((float)$budget) ?></span>
                                            <span class="proj-budget-sub">
                                                <?php if ($invoiced > 0): ?>
                                                    <?= Money::format((float)$invoiced) ?> invoiced
                                                <?php else: ?>
                                                    No invoices yet
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 5. Timeline & Deadline -->
                                    <td>
                                        <div class="proj-timeline-cell">
                                            <span class="deadline-chip <?= $chipClass ?>">
                                                <i class="bi <?= $chipIcon ?>"></i>
                                                <?= $chipText ?>
                                            </span>
                                            <span style="font-size:0.74rem; color:#94A3B8;">
                                                Started <?= !empty($p['start_date']) ? date('M j, Y', strtotime($p['start_date'])) : '&mdash;' ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 6. Deliverable Tasks Counter -->
                                    <td>
                                        <div style="font-weight: 700; color: #1E293B; font-size: 0.9rem;">
                                            <?= $completedTasks ?> <span style="font-weight: 500; font-size: 0.8rem; color: #64748B;">/ <?= $totalTasks ?></span>
                                        </div>
                                        <div style="font-size: 0.74rem; color: #94A3B8;">
                                            Deliverables
                                        </div>
                                    </td>

                                    <!-- 7. Actions -->
                                    <td style="text-align:right;">
                                        <div class="row-actions-group" style="justify-content: flex-end;">
                                            <a href="<?= Auth::base('projects/view?id=' . $p['id']) ?>" class="btn-icon-sm btn-icon-view" title="View Project Dashboard">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                                <a href="<?= Auth::base('tasks/create?project_id=' . $p['id']) ?>" class="btn-icon-sm btn-icon-task" title="Add Task">
                                                    <i class="bi bi-plus-lg"></i>
                                                </a>
                                                <a href="<?= Auth::base('projects/edit?id=' . $p['id']) ?>" class="btn-icon-sm btn-icon-edit" title="Edit Project">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form method="POST" action="<?= Auth::base('projects/delete') ?>" style="display:inline; margin:0;"
                                                      onsubmit="return confirm('Permanently delete project \'<?= htmlspecialchars(addslashes($p['title'])) ?>\' and its associated tasks?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                    <button type="submit" class="btn-icon-sm btn-delete" title="Delete Project">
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

            <?php else: ?>
                <!-- ── Grid Cards View (Alternative) ───────────────────────── -->
                <div class="projects-grid">
                    <?php foreach ($projects as $p): ?>
                        <?php 
                            $statusKey = $p['status'] ?? 'planning';
                            $statusLabel = Project::STATUSES[$statusKey] ?? ucfirst($statusKey);
                            $progress = (float)($p['progress'] ?? 0);
                            $budget = (float)($p['budget'] ?? 0);
                            $isOverdue = (!empty($p['deadline']) && $p['deadline'] < date('Y-m-d') && $statusKey !== 'completed');
                            $isDueSoon = (!empty($p['deadline']) && !$isOverdue && $p['deadline'] <= date('Y-m-d', strtotime('+7 days')) && $statusKey !== 'completed');
                            
                            $deadlineFormatted = !empty($p['deadline']) ? date('M j, Y', strtotime($p['deadline'])) : 'No deadline';
                            $fillClass = ($progress >= 100 || $statusKey === 'completed') ? 'progress-fill-complete' : ($statusKey === 'review' ? 'progress-fill-review' : '');
                        ?>
                        <div class="project-card">
                            <div class="project-card-header">
                                <div class="project-card-title-group">
                                    <a href="<?= Auth::base('clients/view?id=' . $p['client_id']) ?>" class="project-client-sub" title="Client Profile">
                                        <i class="bi bi-building"></i>
                                        <span><?= htmlspecialchars($p['client_name']) ?></span>
                                    </a>
                                    <a href="<?= Auth::base('projects/view?id=' . $p['id']) ?>" class="project-card-title">
                                        <?= htmlspecialchars($p['title']) ?>
                                    </a>
                                </div>
                                <span class="badge-project-status badge-proj-<?= $statusKey ?>">
                                    <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                    <?= $statusLabel ?>
                                </span>
                            </div>

                            <div class="project-card-body">
                                <?php if (!empty($p['description'])): ?>
                                    <p class="project-description-snippet"><?= htmlspecialchars($p['description']) ?></p>
                                <?php endif; ?>

                                <!-- Progress Bar -->
                                <div class="project-progress-wrap" style="max-width:none;">
                                    <div class="project-progress-meta">
                                        <span>Progress</span>
                                        <span><?= number_format($progress, 0) ?>%</span>
                                    </div>
                                    <div class="progress-track">
                                        <div class="progress-fill <?= $fillClass ?>" style="width: <?= min(100, max(0, $progress)) ?>%;"></div>
                                    </div>
                                </div>

                                <!-- Key Metrics: Tasks & Budget -->
                                <div class="project-card-stats">
                                    <div class="project-stat-item">
                                        <span class="stat-caption">Budget</span>
                                        <span class="stat-data"><?= Money::format((float)$budget) ?></span>
                                    </div>
                                    <div class="project-stat-item">
                                        <span class="stat-caption">Tasks</span>
                                        <span class="stat-data">
                                            <?= (int)$p['completed_tasks'] ?> / <?= (int)$p['total_tasks'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="project-card-footer">
                                <span class="deadline-chip <?= $isOverdue ? 'deadline-chip-overdue' : ($isDueSoon ? 'deadline-chip-soon' : '') ?>">
                                    <i class="bi <?= $isOverdue ? 'bi-exclamation-octagon-fill' : 'bi-calendar3' ?>"></i>
                                    <span><?= $deadlineFormatted ?></span>
                                </span>

                                <div class="row-actions-group">
                                    <a href="<?= Auth::base('projects/view?id=' . $p['id']) ?>" class="btn-card-view" title="Open Project Workspace">
                                        <span>Open</span>
                                        <i class="bi bi-arrow-right-short" style="font-size:1.1rem; margin-left:-3px;"></i>
                                    </a>
                                    <?php if (Auth::role() !== 'client' && Auth::role() !== 'customer'): ?>
                                    <a href="<?= Auth::base('tasks/create?project_id=' . $p['id']) ?>" class="btn-icon-sm btn-icon-task" title="Add Task">
                                        <i class="bi bi-plus-lg"></i>
                                    </a>
                                    <a href="<?= Auth::base('projects/edit?id=' . $p['id']) ?>" class="btn-icon-sm btn-icon-edit" title="Edit Project">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../layouts/pagination.php'; ?>
        </main>
    </div>
</div>

</body>
</html>
