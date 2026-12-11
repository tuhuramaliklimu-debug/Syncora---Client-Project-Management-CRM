<?php
// app/views/tasks/view.php — Task Details & Profile

$isDone = ($task['status'] === 'completed');
$isOverdue = (!$isDone && !empty($task['due_date']) && strtotime($task['due_date']) < strtotime('today'));
$createdDate = date('M j, Y, g:i A', strtotime($task['created_at']));
$completedDate = !empty($task['completed_at']) ? date('M j, Y, g:i A', strtotime($task['completed_at'])) : null;

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($task['title']) ?> — Task Details — Syncora</title>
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

            <!-- Navigation Breadcrumbs -->
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="<?= Auth::base('tasks') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-arrow-left"></i> All Tasks
                </a>
                <?php if (!empty($task['project_id'])): ?>
                    <a href="<?= Auth::base('projects/' . $task['project_id']) ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                        <i class="bi bi-folder2"></i> <?= htmlspecialchars($task['project_title']) ?>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Task Hero Card -->
            <div class="client-hero-card" style="background: linear-gradient(135deg, #FFF7D6 0%, #ABC6E7 100%);">
                <div class="client-hero-info">
                    <div class="client-hero-avatar" style="background:#FFFFFF; color:<?= $isDone ? 'var(--color-success)' : 'var(--color-primary-dk)' ?>;">
                        <i class="bi <?= $isDone ? 'bi-check2-circle' : 'bi-check2-square' ?>"></i>
                    </div>
                    <div class="client-hero-meta">
                        <h1><?= htmlspecialchars($task['title']) ?></h1>
                        <div class="client-hero-tags">
                            <!-- Status Pill -->
                            <span class="chip-status chip-status-<?= htmlspecialchars($task['status']) ?>">
                                <?= str_replace('_', ' ', ucfirst(htmlspecialchars($task['status']))) ?>
                            </span>

                            <!-- Priority Pill -->
                            <span class="chip-priority chip-priority-<?= htmlspecialchars($task['priority']) ?>">
                                <i class="bi bi-flag-fill" style="font-size:0.65rem;"></i>
                                <?= ucfirst(htmlspecialchars($task['priority'])) ?> Priority
                            </span>

                            <!-- Overdue Indicator -->
                            <?php if ($isOverdue): ?>
                                <span class="due-date-chip overdue">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Overdue since <?= date('M j, Y', strtotime($task['due_date'])) ?>
                                </span>
                            <?php elseif (!empty($task['due_date'])): ?>
                                <span class="due-date-chip">
                                    <i class="bi bi-calendar3"></i> Due <?= date('M j, Y', strtotime($task['due_date'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="module-actions">
                    <!-- 1-Click Status Advance (not for read-only clients) -->
                    <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                    <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" style="display:inline; margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= $task['id'] ?>">

                        <?php if ($task['status'] === 'to_do'): ?>
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="btn-action-primary" style="background:#1E3A5F;">
                                <i class="bi bi-arrow-right-circle"></i>
                                <span>Start Progress</span>
                            </button>
                        <?php elseif ($task['status'] === 'in_progress'): ?>
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn-action-primary" style="background:var(--color-success);">
                                <i class="bi bi-check-circle"></i>
                                <span>Mark as Completed</span>
                            </button>
                        <?php elseif ($task['status'] === 'completed'): ?>
                            <input type="hidden" name="status" value="to_do">
                            <button type="submit" class="btn-secondary">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span>Reopen Task</span>
                            </button>
                        <?php endif; ?>
                    </form>
                    <?php endif; ?>

                    <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                    <a href="<?= Auth::base('tasks/edit?id=' . $task['id']) ?>" class="btn-secondary">
                        <i class="bi bi-pencil"></i> Edit
                    </a>

                    <form method="POST" action="<?= Auth::base('tasks/delete') ?>" style="display:inline; margin:0;"
                          onsubmit="return confirm('Are you sure you want to delete this task?');">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= $task['id'] ?>">
                        <button type="submit" class="btn-icon-sm btn-delete" style="width:38px; height:38px;" title="Delete Task">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Details Grid -->
            <div class="client-profile-grid">
                <!-- Left Column: Attributes & Timelines -->
                <div>
                    <!-- Task Properties Card -->
                    <div class="profile-card">
                        <h3><i class="bi bi-info-circle" style="color:var(--color-primary)"></i> Properties</h3>
                        <div class="detail-list">
                            <!-- Parent Project -->
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-folder2"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Project</div>
                                    <div class="detail-value">
                                        <?php if (!empty($task['project_id'])): ?>
                                            <a href="<?= Auth::base('projects/' . $task['project_id']) ?>">
                                                <?= htmlspecialchars($task['project_title']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">General / Standalone</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Client -->
                            <?php if (!empty($task['client_name'])): ?>
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-people"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Client</div>
                                    <div class="detail-value">
                                        <a href="<?= Auth::base('clients/view?id=' . $task['client_id']) ?>">
                                            <?= htmlspecialchars($task['client_name']) ?>
                                            <?php if (!empty($task['client_company'])): ?>
                                                (<?= htmlspecialchars($task['client_company']) ?>)
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Assignee -->
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-person"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Assigned To</div>
                                    <div class="detail-value">
                                        <?= !empty($task['assignee_name']) ? htmlspecialchars($task['assignee_name']) : '<span class="text-muted">Unassigned</span>' ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Due Date -->
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-calendar-event"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Due Date</div>
                                    <div class="detail-value">
                                        <?php if (!empty($task['due_date'])): ?>
                                            <span class="<?= $isOverdue ? 'due-date-chip overdue' : '' ?>">
                                                <?= date('l, M j, Y', strtotime($task['due_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">No deadline set</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Timestamps -->
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-clock-history"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Created</div>
                                    <div class="detail-value" style="font-size:0.82rem; color:var(--color-muted);">
                                        <?= $createdDate ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($completedDate): ?>
                            <div class="detail-item">
                                <div class="detail-icon" style="background:#DCFCE7; color:#15803D;"><i class="bi bi-check-all"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Completed At</div>
                                    <div class="detail-value" style="font-size:0.82rem; color:#15803D; font-weight:600;">
                                        <?= $completedDate ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Description & Instructions -->
                <div>
                    <div class="profile-card">
                        <h3><i class="bi bi-text-left" style="color:var(--color-primary)"></i> Scope & Description</h3>
                        <?php if (!empty($task['description'])): ?>
                            <div style="font-size:0.92rem; line-height:1.7; color:var(--color-text); white-space:pre-wrap; background:#FAFCFE; border:1px solid var(--color-border); padding:1.25rem; border-radius:var(--radius-md);">
                                <?= nl2br(htmlspecialchars($task['description'])) ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:2rem 1rem; color:var(--color-muted); font-size:0.88rem;">
                                <i class="bi bi-chat-left-text" style="font-size:1.6rem; display:block; margin-bottom:0.5rem; color:#CBD5E1;"></i>
                                No description entered for this task.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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
