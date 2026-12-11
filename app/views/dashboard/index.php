<?php
// app/views/dashboard/index.php — Role-specific CRM dashboard view
$hasData = ($stats['total_clients'] > 0 || $stats['active_projects'] > 0 || $stats['completed_projects'] > 0);
$isClient = in_array($role, ['client', 'customer'], true); // customer is a client-portal role too
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Syncora</title>
    <!-- Typography & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/dashboard.css') ?>">
</head>
<body>

<div class="app-layout">
    <!-- 1. Left Sidebar -->
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <!-- 2. Main Content -->
    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <!-- Welcome Header -->
            <div class="welcome-banner">
                <div>
                    <h1 class="welcome-title">Welcome back, <?= htmlspecialchars($userName) ?>!</h1>
                    <p class="welcome-desc">Here is your project overview, workload progress, and financial health.</p>
                </div>
                <?php if (!$isClient): ?>
                <div class="welcome-actions">
                    <a href="<?= Auth::base('clients/create') ?>" class="btn-action-primary" style="background:#FFFFFF; color:var(--color-text); border:1px solid #E2E8F0; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                        <i class="bi bi-person-plus"></i>
                        <span>New Client</span>
                    </a>
                    <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Project</span>
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Stats Metrics Row -->
            <div class="stats-grid">
                <!-- Clients -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title"><?= $isClient ? 'Account Profile' : 'Total Clients' ?></span>
                        <div class="stat-icon accent-yellow"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_clients']) ?></div>
                    <div class="stat-meta"><i class="bi bi-check-circle-fill" style="color:var(--color-success)"></i> Active directory</div>
                </div>

                <!-- Active Projects -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Active Projects</span>
                        <div class="stat-icon accent-blue"><i class="bi bi-folder2-open"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['active_projects']) ?></div>
                    <div class="stat-meta"><i class="bi bi-clock-history"></i> In progress / planning</div>
                </div>

                <!-- Pending Tasks -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Pending Tasks</span>
                        <div class="stat-icon accent-peach"><i class="bi bi-check2-square"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['pending_tasks']) ?></div>
                    <div class="stat-meta">
                        <?php if ($stats['overdue_tasks'] > 0): ?>
                            <span style="color:var(--color-danger); font-weight:600;">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?= $stats['overdue_tasks'] ?> Overdue
                            </span>
                        <?php else: ?>
                            <span style="color:var(--color-success);"><i class="bi bi-check2"></i> On track</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Total Revenue -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title"><?= $isClient ? 'Total Paid' : 'Total Revenue' ?></span>
                        <div class="stat-icon accent-cream"><i class="bi bi-wallet2"></i></div>
                    </div>
                    <div class="stat-value"><?= Money::format((float)$stats['total_revenue']) ?></div>
                    <div class="stat-meta"><i class="bi bi-arrow-up-right" style="color:var(--color-success)"></i> Settled payments</div>
                </div>

                <!-- Outstanding Invoices -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Outstanding</span>
                        <div class="stat-icon accent-yellow"><i class="bi bi-receipt"></i></div>
                    </div>
                    <div class="stat-value"><?= Money::format((float)$stats['outstanding_invoices']) ?></div>
                    <div class="stat-meta"><i class="bi bi-hourglass-split"></i> Awaiting payment</div>
                </div>

                <!-- ScopeGuard -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">ScopeGuard</span>
                        <div class="stat-icon accent-green"><i class="bi bi-shield-check"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['pending_scope_requests']) ?></div>
                    <div class="stat-meta"><i class="bi bi-bell"></i> Pending change requests</div>
                </div>
            </div>

            <!-- Visual Charts -->
            <div class="charts-grid">
                <!-- Project Status Distribution -->
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Project Status Overview</h3>
                            <span class="card-box-subtitle">Distribution across active workflow stages</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="projectStatusChart"></canvas>
                    </div>
                </div>

                <!-- Monthly Revenue Chart -->
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Revenue Trajectory</h3>
                            <span class="card-box-subtitle">Monthly payments collected (past 6 months)</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Task completion & ScopeGuard statistics -->
            <?php
                $taskTotal = $taskChart['to_do'] + $taskChart['in_progress'] + $taskChart['completed'];
                $taskRate  = $taskTotal ? (int)round($taskChart['completed'] / $taskTotal * 100) : 0;
            ?>
            <div class="charts-grid">
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Task Completion</h3>
                            <span class="card-box-subtitle">Tasks added vs completed per week (past 8 weeks)</span>
                        </div>
                        <a href="<?= Auth::base('tasks') ?>" class="nav-item-link" style="padding:0; font-size:0.82rem;">
                            View all &rarr;
                        </a>
                    </div>
                    <div class="chart-kpis">
                        <div class="chart-kpi">
                            <strong><?= $taskRate ?>%</strong>
                            <span><?= $taskChart['completed'] ?> of <?= $taskTotal ?> done</span>
                        </div>
                        <div class="chart-kpi">
                            <strong><?= $taskChart['in_progress'] ?></strong>
                            <span>In progress</span>
                        </div>
                        <div class="chart-kpi">
                            <strong><?= $taskChart['to_do'] ?></strong>
                            <span>To do</span>
                        </div>
                        <div class="chart-kpi <?= $taskChart['overdue'] ? 'is-alert' : '' ?>">
                            <strong><?= $taskChart['overdue'] ?></strong>
                            <span>Overdue</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="taskChart" role="img"
                                aria-label="Tasks added and completed per week over the past 8 weeks. <?= $taskRate ?>% of all tasks are complete."></canvas>
                    </div>
                </div>

                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">ScopeGuard Statistics</h3>
                            <span class="card-box-subtitle">Change requests by status</span>
                        </div>
                        <a href="<?= Auth::base('scope-guard') ?>" class="nav-item-link" style="padding:0; font-size:0.82rem;">
                            View all &rarr;
                        </a>
                    </div>
                    <div class="chart-kpis">
                        <div class="chart-kpi">
                            <strong><?= $scopeChart['total'] ?></strong>
                            <span>Requests</span>
                        </div>
                        <div class="chart-kpi">
                            <strong><?= $scopeChart['approval_rate'] === null ? '—' : $scopeChart['approval_rate'] . '%' ?></strong>
                            <span>Approval rate</span>
                        </div>
                        <div class="chart-kpi is-good">
                            <strong><?= Money::format((float)$scopeChart['approved_cost']) ?></strong>
                            <span>Approved extra</span>
                        </div>
                        <div class="chart-kpi">
                            <strong>+<?= $scopeChart['approved_days'] ?>d</strong>
                            <span>Approved time</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <?php if ($scopeChart['total'] === 0): ?>
                            <p class="card-box-subtitle">No change requests yet.</p>
                        <?php else: ?>
                            <canvas id="scopeChart" role="img"
                                    aria-label="Change requests: <?= $scopeChart['counts']['pending'] ?> pending review, <?= $scopeChart['counts']['estimated'] ?> awaiting decision, <?= $scopeChart['counts']['approved'] ?> approved, <?= $scopeChart['counts']['rejected'] ?> rejected."></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Split Section: Recent Projects & Upcoming Tasks -->
            <div class="dashboard-columns">
                <!-- Recent Projects -->
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Recent Projects</h3>
                            <span class="card-box-subtitle">Active project pipeline and deliverable progress</span>
                        </div>
                        <a href="<?= Auth::base('projects') ?>" class="nav-item-link" style="padding:0; font-size:0.82rem;">
                            View all &rarr;
                        </a>
                    </div>

                    <?php if (empty($recentProjects)): ?>
                        <div class="empty-state">
                            <i class="bi bi-folder-plus"></i>
                            <div class="empty-state-title">No projects recorded yet</div>
                            <p class="empty-state-desc">Create your first project to begin tracking milestones and deliverables.</p>
                            <?php if (!$isClient): ?>
                            <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary">Create Project</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Client</th>
                                        <th>Budget</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentProjects as $proj): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($proj['title']) ?></strong>
                                            <div style="font-size:0.75rem; color:var(--color-muted);">
                                                Due: <?= $proj['deadline'] ? date('M j, Y', strtotime($proj['deadline'])) : 'Open' ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($proj['client_name']) ?></td>
                                        <td><?= Money::format((float)$proj['budget']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress-track">
                                                    <div class="progress-fill <?= $proj['progress'] >= 100 ? 'done' : '' ?>"
                                                         style="width: <?= min(100, max(0, (float)$proj['progress'])) ?>%;"></div>
                                                </div>
                                                <span style="font-size:0.75rem; color:var(--color-muted);">
                                                    <?= (int)$proj['progress'] ?>%
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge-status badge-<?= htmlspecialchars($proj['status']) ?>">
                                                <?= str_replace('_', ' ', htmlspecialchars($proj['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Priority Tasks -->
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Priority Tasks</h3>
                            <span class="card-box-subtitle">Immediate deliverables and action items</span>
                        </div>
                        <a href="<?= Auth::base('tasks') ?>" class="nav-item-link" style="padding:0; font-size:0.82rem;">
                            View all &rarr;
                        </a>
                    </div>

                    <?php if (empty($recentTasks)): ?>
                        <div class="empty-state">
                            <i class="bi bi-check2-all"></i>
                            <div class="empty-state-title">No pending tasks</div>
                            <p class="empty-state-desc">You are all caught up on all project action items.</p>
                        </div>
                    <?php else: ?>
                        <div class="task-list">
                            <?php foreach ($recentTasks as $task): ?>
                            <div class="task-item">
                                <div class="task-info">
                                    <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                                    <div class="task-meta">
                                        <?= htmlspecialchars($task['project_title']) ?> &bull;
                                        Due: <?= $task['due_date'] ? date('M j', strtotime($task['due_date'])) : 'No date' ?>
                                    </div>
                                </div>
                                <div>
                                    <span class="badge-priority priority-<?= htmlspecialchars($task['priority']) ?>">
                                        <?= htmlspecialchars($task['priority']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Mobile Sidebar Toggle
function toggleSidebar() {
    document.getElementById('appSidebar').classList.toggle('open');
}

// 1. Project Status Chart (Doughnut)
const statusData = <?= json_encode($statusChart) ?>;
const statusCanvas = document.getElementById('projectStatusChart');
if (statusCanvas) {
    const totalStatusCount = Object.values(statusData).reduce((a, b) => a + b, 0);
    new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: ['Planning', 'In Progress', 'Review', 'Completed'],
            datasets: [{
                data: [
                    statusData.planning || 0,
                    statusData.in_progress || 0,
                    statusData.review || 0,
                    statusData.completed || 0
                ],
                backgroundColor: ['#FFF2B2', '#ABC6E7', '#FFE0BA', '#47B881'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'Inter', size: 12 } } }
            },
            cutout: '68%'
        }
    });
}

// 2. Revenue Chart (Bar)
const revenueData = <?= json_encode($revenueChart) ?>;
const revenueCanvas = document.getElementById('revenueChart');
if (revenueCanvas) {
    new Chart(revenueCanvas, {
        type: 'bar',
        data: {
            labels: revenueData.labels,
            datasets: [{
                label: 'Revenue',
                data: revenueData.values,
                backgroundColor: '#7FABD6',
                borderRadius: 6,
                maxBarThickness: 32
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#F1F5F9' },
                    ticks: {
                        callback: val => <?= json_encode(Money::symbol()) ?> + val,
                        font: { family: 'Inter', size: 11 }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Inter', size: 11 } }
                }
            }
        }
    });
}

// 3. Task Completion (grouped bars: added vs completed per week)
const taskData = <?= json_encode($taskChart) ?>;
const taskCanvas = document.getElementById('taskChart');
if (taskCanvas) {
    new Chart(taskCanvas, {
        type: 'bar',
        data: {
            labels: taskData.labels,
            datasets: [
                { label: 'Added',     data: taskData.added, backgroundColor: '#ABC6E7', borderRadius: 5, maxBarThickness: 18 },
                { label: 'Completed', data: taskData.done,  backgroundColor: '#47B881', borderRadius: 5, maxBarThickness: 18 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'Inter', size: 12 } } }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { precision: 0, font: { family: 'Inter', size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 11 } } }
            }
        }
    });
}

// 4. ScopeGuard (horizontal bars by status)
const scopeData = <?= json_encode($scopeChart['counts']) ?>;
const scopeCanvas = document.getElementById('scopeChart');
if (scopeCanvas) {
    new Chart(scopeCanvas, {
        type: 'bar',
        data: {
            labels: ['Pending', 'Awaiting', 'Approved', 'Rejected'],
            datasets: [{
                data: [scopeData.pending, scopeData.estimated, scopeData.approved, scopeData.rejected],
                backgroundColor: ['#FFE0BA', '#ABC6E7', '#47B881', '#F2A7A0'],
                borderRadius: 6,
                maxBarThickness: 26
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { precision: 0, font: { family: 'Inter', size: 11 } } },
                y: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 12 } } }
            }
        }
    });
}
</script>

</body>
</html>

