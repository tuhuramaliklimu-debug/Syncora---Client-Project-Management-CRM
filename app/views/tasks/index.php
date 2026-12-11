<?php
// app/views/tasks/index.php — Tasks Directory (List & Kanban Board Views)

$currentStatus   = $_GET['status'] ?? '';
$currentPriority = $_GET['priority'] ?? '';
$currentProject  = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$searchQuery     = $_GET['search'] ?? '';
$viewMode        = $viewMode ?? 'list';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Helper to construct query strings while preserving current filters
$filterUrl = function(array $overrides = []) use ($currentStatus, $currentPriority, $currentProject, $searchQuery, $viewMode): string {
    $params = [
        'status'     => $currentStatus,
        'priority'   => $currentPriority,
        'project_id' => $currentProject ?: null,
        'search'     => $searchQuery,
        'view'       => $viewMode,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $filtered = array_filter($params, fn($val) => $val !== null && $val !== '');
    return Auth::base('tasks' . (!empty($filtered) ? '?' . http_build_query($filtered) : ''));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/tasks.css') ?>">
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
                    <h1>Task Management</h1>
                    <p>Track project deliverables, action items, deadlines, and completion progress.</p>
                </div>
                <div class="module-actions">
                    <!-- View Mode Switcher -->
                    <div class="view-mode-toggle">
                        <a href="<?= $filterUrl(['view' => 'list']) ?>" class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" title="List View">
                            <i class="bi bi-list-task"></i> List
                        </a>
                        <a href="<?= $filterUrl(['view' => 'board']) ?>" class="view-btn <?= $viewMode === 'board' ? 'active' : '' ?>" title="Kanban Board View">
                            <i class="bi bi-kanban"></i> Board
                        </a>
                    </div>

                    <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                    <a href="<?= Auth::base('tasks/create' . ($currentProject ? '?project_id=' . $currentProject : '')) ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Task</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Metric Cards Row -->
            <div class="stats-grid">
                <!-- Total Tasks -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Tasks</span>
                        <div class="stat-icon accent-blue"><i class="bi bi-check2-square"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total']) ?></div>
                    <div class="stat-meta"><i class="bi bi-collection"></i> Across all projects</div>
                </div>

                <!-- To Do -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">To Do</span>
                        <div class="stat-icon accent-yellow"><i class="bi bi-circle"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['to_do']) ?></div>
                    <div class="stat-meta"><i class="bi bi-hourglass"></i> Pending kickoff</div>
                </div>

                <!-- In Progress -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">In Progress</span>
                        <div class="stat-icon accent-peach"><i class="bi bi-arrow-repeat"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['in_progress']) ?></div>
                    <div class="stat-meta"><i class="bi bi-lightning-charge"></i> Active execution</div>
                </div>

                <!-- Completed -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Completed</span>
                        <div class="stat-icon accent-green"><i class="bi bi-check-circle-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['completed']) ?></div>
                    <div class="stat-meta">
                        <?php if ($stats['overdue'] > 0): ?>
                            <span style="color:var(--color-danger); font-weight:600;">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?= $stats['overdue'] ?> overdue
                            </span>
                        <?php else: ?>
                            <span style="color:var(--color-success);"><i class="bi bi-check2"></i> All on schedule</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="toolbar-card">
                <!-- Status Filter Tabs -->
                <div class="filter-tabs">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= empty($currentStatus) ? 'active' : '' ?>">
                        <span>All</span>
                        <span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <a href="<?= $filterUrl(['status' => 'to_do']) ?>" class="filter-tab <?= $currentStatus === 'to_do' ? 'active' : '' ?>">
                        <span>To Do</span>
                        <span class="tab-badge"><?= $stats['to_do'] ?></span>
                    </a>
                    <a href="<?= $filterUrl(['status' => 'in_progress']) ?>" class="filter-tab <?= $currentStatus === 'in_progress' ? 'active' : '' ?>">
                        <span>In Progress</span>
                        <span class="tab-badge"><?= $stats['in_progress'] ?></span>
                    </a>
                    <a href="<?= $filterUrl(['status' => 'completed']) ?>" class="filter-tab <?= $currentStatus === 'completed' ? 'active' : '' ?>">
                        <span>Completed</span>
                        <span class="tab-badge"><?= $stats['completed'] ?></span>
                    </a>
                </div>

                <!-- Secondary Filter Selects & Search Form -->
                <form method="GET" action="<?= Auth::base('tasks') ?>" style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; margin-left:auto;">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                    <?php if (!empty($currentStatus)): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>">
                    <?php endif; ?>

                    <!-- Priority Filter -->
                    <select name="priority" class="filter-dropdown-select" onchange="this.form.submit()">
                        <option value="">Priority: All</option>
                        <option value="high" <?= $currentPriority === 'high' ? 'selected' : '' ?>>High</option>
                        <option value="medium" <?= $currentPriority === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="low" <?= $currentPriority === 'low' ? 'selected' : '' ?>>Low</option>
                    </select>

                    <!-- Project Filter -->
                    <?php if (!empty($projects)): ?>
                    <select name="project_id" class="filter-dropdown-select" onchange="this.form.submit()">
                        <option value="">Project: All</option>
                        <?php foreach ($projects as $proj): ?>
                            <option value="<?= $proj['id'] ?>" <?= $currentProject === (int)$proj['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($proj['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>

                    <!-- Search Input Box -->
                    <div class="search-input-wrapper" style="width:200px;">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" placeholder="Search tasks..." value="<?= htmlspecialchars($searchQuery) ?>">
                    </div>

                    <?php if (!empty($searchQuery) || !empty($currentPriority) || !empty($currentProject)): ?>
                        <a href="<?= Auth::base('tasks?view=' . $viewMode . ($currentStatus ? '&status=' . $currentStatus : '')) ?>" 
                           class="btn-secondary" title="Clear filters" style="padding:0.45rem 0.65rem;">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- View: Kanban Board vs List -->
            <?php if ($viewMode === 'board'): ?>
                <!-- ── KANBAN BOARD VIEW ── -->
                <div class="kanban-board">
                    <!-- Column: To Do -->
                    <div class="kanban-column">
                        <div class="kanban-col-header col-todo">
                            <div class="kanban-col-title">
                                <i class="bi bi-circle" style="color:#64748B;"></i>
                                <span>To Do</span>
                            </div>
                            <span class="kanban-col-badge"><?= count($boardTasks['to_do']) ?></span>
                        </div>
                        <div class="kanban-col-body">
                            <?php if (empty($boardTasks['to_do'])): ?>
                                <div style="text-align:center; padding:2rem 1rem; color:var(--color-muted); font-size:0.82rem;">
                                    No tasks to do
                                </div>
                            <?php else: ?>
                                <?php foreach ($boardTasks['to_do'] as $task): ?>
                                    <?php include __DIR__ . '/_card.php'; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Column: In Progress -->
                    <div class="kanban-column">
                        <div class="kanban-col-header col-progress">
                            <div class="kanban-col-title">
                                <i class="bi bi-arrow-repeat" style="color:var(--color-primary-dk);"></i>
                                <span>In Progress</span>
                            </div>
                            <span class="kanban-col-badge"><?= count($boardTasks['in_progress']) ?></span>
                        </div>
                        <div class="kanban-col-body">
                            <?php if (empty($boardTasks['in_progress'])): ?>
                                <div style="text-align:center; padding:2rem 1rem; color:var(--color-muted); font-size:0.82rem;">
                                    No tasks in progress
                                </div>
                            <?php else: ?>
                                <?php foreach ($boardTasks['in_progress'] as $task): ?>
                                    <?php include __DIR__ . '/_card.php'; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Column: Completed -->
                    <div class="kanban-column">
                        <div class="kanban-col-header col-completed">
                            <div class="kanban-col-title">
                                <i class="bi bi-check-circle-fill" style="color:var(--color-success);"></i>
                                <span>Completed</span>
                            </div>
                            <span class="kanban-col-badge"><?= count($boardTasks['completed']) ?></span>
                        </div>
                        <div class="kanban-col-body">
                            <?php if (empty($boardTasks['completed'])): ?>
                                <div style="text-align:center; padding:2rem 1rem; color:var(--color-muted); font-size:0.82rem;">
                                    No completed tasks
                                </div>
                            <?php else: ?>
                                <?php foreach ($boardTasks['completed'] as $task): ?>
                                    <?php include __DIR__ . '/_card.php'; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- ── LIST VIEW ── -->
                <div class="table-card">
                    <div class="table-card-header">
                        <h2 class="table-card-title">
                            <i class="bi bi-check2-square" style="color:var(--color-primary);"></i>
                            <span>Tasks (<?= $pager['total'] ?? count($tasks) ?>)</span>
                        </h2>
                    </div>

                    <?php if (empty($tasks)): ?>
                        <div class="empty-state">
                            <i class="bi bi-clipboard-check"></i>
                            <div class="empty-state-title">No tasks found</div>
                            <p class="empty-state-desc">
                                <?= !empty($searchQuery) || !empty($currentStatus) || !empty($currentPriority)
                                    ? 'No tasks match your current filter and search options.'
                                    : 'You have no tasks created yet. Create a task to track deliverables!' ?>
                            </p>
                            <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                            <a href="<?= Auth::base('tasks/create' . ($currentProject ? '?project_id=' . $currentProject : '')) ?>" class="btn-action-primary">
                                <i class="bi bi-plus-lg"></i>
                                <span>Add New Task</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div>
                            <?php foreach ($tasks as $task): ?>
                                <?php 
                                    $isDone = ($task['status'] === 'completed');
                                    $isOverdue = (!$isDone && !empty($task['due_date']) && strtotime($task['due_date']) < strtotime('today'));
                                ?>
                                <div class="task-row-item <?= $isDone ? 'completed' : '' ?>">
                                    <div class="task-row-left">
                                        <!-- Quick Checkbox Toggle Form -->
                                        <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" class="task-checkbox-form">
                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $isDone ? 'to_do' : 'completed' ?>">
                                            <button type="submit" class="task-checkbox-btn <?= $isDone ? 'checked' : '' ?>" <?= in_array(Auth::role(), ['client', 'customer'], true) ? 'disabled' : '' ?> title="<?= $isDone ? 'Mark as Incomplete' : 'Mark as Completed' ?>">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>

                                        <!-- Title & Meta Tags -->
                                        <div class="task-content">
                                            <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="task-title-link">
                                                <?= htmlspecialchars($task['title']) ?>
                                            </a>
                                            <div class="task-meta-tags">
                                                <!-- Project Chip -->
                                                <?php if (!empty($task['project_title'])): ?>
                                                    <a href="<?= Auth::base('projects/' . $task['project_id']) ?>" class="project-chip">
                                                        <i class="bi bi-folder2"></i> <?= htmlspecialchars($task['project_title']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="project-chip" style="color:var(--color-muted);">
                                                        <i class="bi bi-dash"></i> General
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Priority Chip -->
                                                <span class="chip-priority chip-priority-<?= htmlspecialchars($task['priority']) ?>">
                                                    <i class="bi bi-flag-fill" style="font-size:0.65rem;"></i>
                                                    <?= ucfirst(htmlspecialchars($task['priority'])) ?>
                                                </span>

                                                <!-- Status Chip -->
                                                <span class="chip-status chip-status-<?= htmlspecialchars($task['status']) ?>">
                                                    <?= str_replace('_', ' ', ucfirst(htmlspecialchars($task['status']))) ?>
                                                </span>

                                                <!-- Due Date Chip -->
                                                <?php if (!empty($task['due_date'])): ?>
                                                    <span class="due-date-chip <?= $isOverdue ? 'overdue' : '' ?>">
                                                        <i class="bi <?= $isOverdue ? 'bi-exclamation-circle-fill' : 'bi-calendar3' ?>"></i>
                                                        <?= date('M j, Y', strtotime($task['due_date'])) ?>
                                                        <?= $isOverdue ? '(Overdue)' : '' ?>
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Assignee Tag -->
                                                <?php if (!empty($task['assignee_name'])): ?>
                                                    <span style="color:var(--color-muted); display:inline-flex; align-items:center; gap:0.25rem;">
                                                        <i class="bi bi-person"></i> <?= htmlspecialchars($task['assignee_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Actions Group -->
                                    <div class="action-btn-group">
                                        <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="btn-icon-sm" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                                        <a href="<?= Auth::base('tasks/edit?id=' . $task['id']) ?>" class="btn-icon-sm" title="Edit Task">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="<?= Auth::base('tasks/delete') ?>" style="display:inline; margin:0;"
                                              onsubmit="return confirm('Delete task \'<?= htmlspecialchars(addslashes($task['title'])) ?>\'?');">
                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                                            <button type="submit" class="btn-icon-sm btn-delete" title="Delete Task">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php require __DIR__ . '/../layouts/pagination.php'; ?>
        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('appSidebar');
    if (sidebar) sidebar.classList.toggle('open');
}
</script>

</body>
</html>
