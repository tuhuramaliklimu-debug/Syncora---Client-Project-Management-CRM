<?php
// app/views/projects/view.php — Project Dashboard, Deliverables & Lifecycle Tracker

$projectId   = (int)$project['id'];
$title       = htmlspecialchars($project['title']);
$clientName  = htmlspecialchars($project['client_name']);
$companyName = htmlspecialchars($project['client_company'] ?? '');
$statusKey   = $project['status'] ?? 'planning';
$statusLabel = Project::STATUSES[$statusKey] ?? ucfirst($statusKey);
$budget      = (float)($project['budget'] ?? 0);
$progress    = (float)($project['progress'] ?? 0);
$isClient    = Auth::role() === 'client' || Auth::role() === 'customer';

// Deadline calculations
$isOverdue = (!empty($project['deadline']) && $project['deadline'] < date('Y-m-d') && $statusKey !== 'completed');
$deadlineFormatted = !empty($project['deadline']) ? date('M j, Y', strtotime($project['deadline'])) : 'Not set';
$startDateFormatted = !empty($project['start_date']) ? date('M j, Y', strtotime($project['start_date'])) : 'Not set';

if (!empty($project['deadline'])) {
    $now = new DateTime();
    $target = new DateTime($project['deadline']);
    $diff = $now->diff($target);
    if ($isOverdue) {
        $daysMsg = $diff->days . ' days overdue';
    } else {
        $daysMsg = $diff->days . ' days left';
    }
} else {
    $daysMsg = 'Open timeline';
}

$fillClass = ($progress >= 100 || $statusKey === 'completed') ? 'progress-fill-complete' : ($statusKey === 'review' ? 'progress-fill-review' : '');

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> — Project Dashboard — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/tasks.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/projects.css') ?>">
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

            <!-- Navigation Breadcrumb -->
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="<?= Auth::base('projects') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-arrow-left"></i> All Projects
                </a>
                <a href="<?= Auth::base('clients/view?id=' . $project['client_id']) ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-building"></i> Client Profile
                </a>
            </div>

            <!-- Project Hero Card -->
            <div class="project-hero-wrap">
                <div class="project-hero-top">
                    <div class="project-hero-title">
                        <div style="margin-bottom:0.35rem;">
                            <a href="<?= Auth::base('clients/view?id=' . $project['client_id']) ?>" class="project-client-sub" style="font-size:0.88rem;">
                                <i class="bi bi-building"></i> <?= $clientName ?> <?= !empty($companyName) ? '(' . $companyName . ')' : '' ?>
                            </a>
                        </div>
                        <h1><?= $title ?></h1>
                        <div class="project-hero-badges">
                            <span class="badge-project-status badge-proj-<?= $statusKey ?>">
                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                <?= $statusLabel ?>
                            </span>

                            <span class="deadline-chip <?= $isOverdue ? 'deadline-chip-overdue' : '' ?>" style="background:#F8FAFC; padding:0.25rem 0.6rem; border-radius:6px; border:1px solid #E2E8F0;">
                                <i class="bi <?= $isOverdue ? 'bi-exclamation-octagon-fill' : 'bi-calendar3' ?>"></i>
                                <span><?= $deadlineFormatted ?> (<?= $daysMsg ?>)</span>
                            </span>

                            <span style="font-size:0.8rem; color:var(--color-muted);">
                                Project #<?= $projectId ?> &bull; Lead: <?= htmlspecialchars($project['owner_name']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="module-actions">
                        <?php if (!$isClient): ?>
                            <!-- Fast Status Changer -->
                            <form method="POST" action="<?= Auth::base('projects/status') ?>" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $projectId ?>">
                                <input type="hidden" name="redirect" value="projects/view?id=<?= $projectId ?>">
                                <select name="status" class="form-select" style="padding:0.4rem 0.75rem; font-size:0.84rem; height:auto; width:auto;" onchange="this.form.submit()" title="Change project status">
                                    <?php foreach (Project::STATUSES as $stKey => $stLabel): ?>
                                        <option value="<?= $stKey ?>" <?= $statusKey === $stKey ? 'selected' : '' ?>>
                                            Status: <?= $stLabel ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>

                            <a href="<?= Auth::base('tasks/create?project_id=' . $projectId) ?>" class="btn-action-primary">
                                <i class="bi bi-plus-lg"></i>
                                <span>Add Task</span>
                            </a>

                            <a href="<?= Auth::base('projects/edit?id=' . $projectId) ?>" class="btn-secondary">
                                <i class="bi bi-pencil"></i> Edit
                            </a>

                            <form method="POST" action="<?= Auth::base('projects/delete') ?>" style="display:inline; margin:0;"
                                  onsubmit="return confirm('Permanently delete project \'<?= htmlspecialchars(addslashes($project['title'])) ?>\' and all tasks?');">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $projectId ?>">
                                <button type="submit" class="btn-icon-sm btn-delete" title="Delete Project" style="width:38px; height:38px;">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Big Progress Bar -->
                <div class="project-progress-wrap" style="gap: 0.5rem;">
                    <div class="project-progress-meta" style="font-size:0.88rem;">
                        <span>Completion Progress
                            <?php if (!empty($updates)): ?>
                                <a href="#updates" class="pu-health pu-health-<?= htmlspecialchars($updates[0]['health']) ?>" style="margin-left:0.4rem; text-decoration:none;"><?= Project::HEALTH[$updates[0]['health']] ?? '' ?></a>
                            <?php endif; ?>
                            <?php if (!$isClient): ?>
                                <a href="#updates" style="margin-left:0.5rem; font-size:0.8rem; font-weight:600; color:var(--color-primary-dk); text-decoration:none;"><i class="bi bi-broadcast"></i> Post update</a>
                            <?php endif; ?>
                        </span>
                        <div style="display:flex; align-items:center; gap:0.5rem;">
                            <span style="font-size:1.1rem; font-weight:700; color:#1E293B;"><?= number_format($progress, 1) ?>%</span>
                            <?php if (!$isClient): ?>
                            <form method="POST" action="<?= Auth::base('projects/recalculate') ?>" style="margin:0;" title="Recalculate progress from completed tasks">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $projectId ?>">
                                <button type="submit" style="background:none; border:none; padding:0; cursor:pointer; color:var(--color-primary); font-size:0.9rem;">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="progress-track" style="height: 12px; border-radius: 8px;">
                        <div class="progress-fill <?= $fillClass ?>" style="width: <?= min(100, max(0, $progress)) ?>%; border-radius: 8px;"></div>
                    </div>
                </div>

                <!-- Overview Metrics Grid -->
                <div class="project-metrics-row">
                    <div class="project-metric-box">
                        <span class="metric-caption">Budget</span>
                        <span class="metric-num"><?= Money::format((float)$budget) ?></span>
                    </div>

                    <div class="project-metric-box">
                        <span class="metric-caption">Deliverables</span>
                        <span class="metric-num">
                            <?= (int)$project['completed_tasks'] ?> <span style="font-size:0.85rem; color:#64748B; font-weight:500;">/ <?= (int)$project['total_tasks'] ?> done</span>
                        </span>
                    </div>

                    <div class="project-metric-box">
                        <span class="metric-caption">Timeline</span>
                        <span class="metric-num" style="font-size:1rem; font-weight:600;">
                            <?= $startDateFormatted ?> &rarr; <?= $deadlineFormatted ?>
                        </span>
                    </div>

                    <div class="project-metric-box">
                        <span class="metric-caption">Billing Invoiced</span>
                        <span class="metric-num"><?= Money::format((float)$project['total_invoiced']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout: Deliverables & Scope -->
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:1.5rem; margin-bottom:2rem;">
                
                <!-- Left: Tasks & Deliverables Table -->
                <div class="profile-card">
                    <div class="profile-card-header" style="display:flex; align-items:center; gap:0.75rem; justify-content:space-between; flex-wrap:wrap; margin-bottom:1rem;">
                        <h3 style="margin:0;"><i class="bi bi-check2-square"></i> Project Deliverables & Tasks</h3>
                        <?php if (!$isClient): ?>
                        <a href="<?= Auth::base('tasks/create?project_id=' . $projectId) ?>" class="btn-action-primary" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                            <i class="bi bi-plus-lg"></i> Add Task
                        </a>
                        <?php endif; ?>
                    </div>

                    <div class="profile-card-body" style="padding:0;">
                        <?php if (empty($tasks)): ?>
                            <div style="padding:2.5rem 1.5rem; text-align:center;">
                                <i class="bi bi-clipboard2-check" style="font-size:2rem; color:#94A3B8; margin-bottom:0.5rem; display:block;"></i>
                                <h4 style="margin:0 0 0.35rem 0; color:#1E293B;">No tasks assigned yet</h4>
                                <p style="color:#64748B; font-size:0.85rem; margin-bottom:1rem;">Break down this project into action items and deliverables to track progress.</p>
                                <?php if (!$isClient): ?>
                                <a href="<?= Auth::base('tasks/create?project_id=' . $projectId) ?>" class="btn-action-primary" style="font-size:0.82rem;">
                                    <i class="bi bi-plus-lg"></i> Create First Task
                                </a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <table class="client-table" style="margin:0;">
                                <thead>
                                    <tr>
                                        <th style="width:36px;"></th>
                                        <th>Deliverable / Task</th>
                                        <th>Priority</th>
                                        <th>Assignee</th>
                                        <th>Due Date</th>
                                        <th style="text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $t): ?>
                                        <?php 
                                            $tDone = ($t['status'] === 'completed');
                                            $tOverdue = (!empty($t['due_date']) && $t['due_date'] < date('Y-m-d') && !$tDone);
                                        ?>
                                        <tr>
                                            <td>
                                                <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" style="margin:0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                                    <input type="hidden" name="redirect" value="projects/view?id=<?= $projectId ?>">
                                                    <button type="submit" class="task-checkbox-btn <?= $tDone ? 'checked' : '' ?>" <?= $isClient ? 'disabled' : '' ?> title="<?= $tDone ? 'Mark Incomplete' : 'Mark Completed' ?>">
                                                        <i class="bi <?= $tDone ? 'bi-check-lg' : '' ?>"></i>
                                                    </button>
                                                </form>
                                            </td>
                                            <td>
                                                <a href="<?= Auth::base('tasks/view?id=' . $t['id']) ?>" class="client-link-name" style="<?= $tDone ? 'text-decoration:line-through; color:#94A3B8;' : '' ?>">
                                                    <?= htmlspecialchars($t['title']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <span class="chip-priority chip-priority-<?= htmlspecialchars($t['priority']) ?>">
                                                    <?= ucfirst(htmlspecialchars($t['priority'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-size:0.82rem; color:#475569;">
                                                    <?= !empty($t['assignee_name']) ? htmlspecialchars($t['assignee_name']) : '<span style="color:#94A3B8;">Unassigned</span>' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-size:0.8rem; <?= $tOverdue ? 'color:#DC2626; font-weight:600;' : 'color:#64748B;' ?>">
                                                    <?= !empty($t['due_date']) ? date('M j', strtotime($t['due_date'])) : '&mdash;' ?>
                                                </span>
                                            </td>
                                            <td style="text-align:right;">
                                                <div class="row-actions-group" style="justify-content: flex-end;">
                                                    <a href="<?= Auth::base('tasks/view?id=' . $t['id']) ?>" class="btn-icon-sm" title="View Task">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <?php if (!$isClient): ?>
                                                    <a href="<?= Auth::base('tasks/edit?id=' . $t['id']) ?>" class="btn-icon-sm" title="Edit Task">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Scope & Client Information -->
                <div style="display:flex; flex-direction:column; gap:1.5rem;">
                    
                    <!-- Scope Description Card -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h3><i class="bi bi-card-text"></i> Scope & Objectives</h3>
                        </div>
                        <div class="profile-card-body">
                            <?php if (!empty($project['description'])): ?>
                                <div style="font-size:0.88rem; line-height:1.65; color:#334155; white-space:pre-wrap;"><?= htmlspecialchars($project['description']) ?></div>
                            <?php else: ?>
                                <p style="color:#94A3B8; font-style:italic; margin:0;">No scope or objective description provided yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Client Organization Card -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h3><i class="bi bi-building"></i> Client Organization</h3>
                        </div>
                        <div class="profile-card-body">
                            <div class="info-row">
                                <span class="info-label">Client Name</span>
                                <span class="info-value">
                                    <a href="<?= Auth::base('clients/view?id=' . $project['client_id']) ?>" style="color:var(--color-primary); font-weight:600; text-decoration:none;">
                                        <?= $clientName ?>
                                    </a>
                                </span>
                            </div>

                            <?php if (!empty($companyName)): ?>
                            <div class="info-row">
                                <span class="info-label">Company</span>
                                <span class="info-value"><?= $companyName ?></span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($project['client_email'])): ?>
                            <div class="info-row">
                                <span class="info-label">Email</span>
                                <span class="info-value">
                                    <a href="mailto:<?= htmlspecialchars($project['client_email']) ?>" style="color:var(--color-text); text-decoration:none;">
                                        <?= htmlspecialchars($project['client_email']) ?>
                                    </a>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($project['client_phone'])): ?>
                            <div class="info-row">
                                <span class="info-label">Phone</span>
                                <span class="info-value">
                                    <a href="tel:<?= htmlspecialchars($project['client_phone']) ?>" style="color:var(--color-text); text-decoration:none;">
                                        <?= htmlspecialchars($project['client_phone']) ?>
                                    </a>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Progress Updates: freelancer status reports (% done, pending, how it's going) -->
            <?php
                $uOld = fn(string $k, string $d = ''): string => htmlspecialchars((string)($updateOld[$k] ?? $d));
                $latestUpdate = $updates[0] ?? null;
            ?>
            <section class="profile-card pu-card" id="updates" aria-labelledby="puTitle">
                <div class="profile-card-header" style="justify-content: space-between;">
                    <h3 id="puTitle"><i class="bi bi-broadcast"></i> Progress Updates</h3>
                    <?php if ($latestUpdate): ?>
                        <span class="pu-health pu-health-<?= htmlspecialchars($latestUpdate['health']) ?>">
                            <?= Project::HEALTH[$latestUpdate['health']] ?? '' ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="profile-card-body pu-body <?= $isClient ? 'pu-body-readonly' : '' ?>">
                    <?php if (!$isClient): ?>
                    <form method="POST" action="<?= Auth::base('projects/updates') ?>" class="pu-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="project_id" value="<?= $projectId ?>">
                        <h4 class="pu-form-title">Post an update</h4>

                        <div class="form-group">
                            <label class="form-label" for="puProgress">Work done <span class="required-star">*</span></label>
                            <div class="pu-progress-input">
                                <input type="range" id="puRange" min="0" max="100" step="1"
                                       value="<?= $uOld('progress', (string)round($progress, 2)) ?>" aria-label="Work done (slider)"
                                       oninput="document.getElementById('puProgress').value = this.value; document.getElementById('puPending').textContent = (100 - this.value) + '% pending';">
                                <div class="pu-num">
                                    <input type="number" id="puProgress" name="progress" min="0" max="100" step="0.5" required
                                           class="form-input <?= isset($updateErrors['progress']) ? 'is-invalid' : '' ?>"
                                           value="<?= $uOld('progress', (string)round($progress, 2)) ?>"
                                           oninput="var v = Math.min(100, Math.max(0, +this.value || 0)); document.getElementById('puRange').value = v; document.getElementById('puPending').textContent = (Math.round((100 - v) * 10) / 10) + '% pending';">
                                    <span>%</span>
                                </div>
                            </div>
                            <div class="form-help" id="puPending" aria-live="polite"><?= round(100 - min(100, max(0, (float)($updateOld['progress'] ?? $progress))), 1) ?>% pending</div>
                            <?php if (isset($updateErrors['progress'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($updateErrors['progress']) ?></div>
                            <?php endif; ?>
                        </div>

                        <fieldset class="form-group pu-health-pick">
                            <legend class="form-label">How is it going? <span class="required-star">*</span></legend>
                            <?php $hSel = $updateOld['health'] ?? ($latestUpdate['health'] ?? 'on_track'); ?>
                            <?php foreach (Project::HEALTH as $hKey => $hLabel): ?>
                                <label class="pu-health-opt pu-health-<?= $hKey ?>">
                                    <input type="radio" name="health" value="<?= $hKey ?>" <?= $hSel === $hKey ? 'checked' : '' ?>>
                                    <?= $hLabel ?>
                                </label>
                            <?php endforeach; ?>
                            <?php if (isset($updateErrors['health'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($updateErrors['health']) ?></div>
                            <?php endif; ?>
                        </fieldset>

                        <div class="form-group">
                            <label class="form-label" for="puSummary">Progress so far <span class="required-star">*</span></label>
                            <textarea id="puSummary" name="summary" rows="3" maxlength="2000" required
                                      class="form-textarea <?= isset($updateErrors['summary']) ? 'is-invalid' : '' ?>"
                                      placeholder="e.g. Checkout flow is finished and tested; started on the payment gateway."><?= $uOld('summary') ?></textarea>
                            <?php if (isset($updateErrors['summary'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($updateErrors['summary']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="puPendingText">Still pending</label>
                            <textarea id="puPendingText" name="pending" rows="3" maxlength="2000"
                                      class="form-textarea <?= isset($updateErrors['pending']) ? 'is-invalid' : '' ?>"
                                      placeholder="e.g. Payment gateway, order emails, final QA."><?= $uOld('pending') ?></textarea>
                            <?php if (isset($updateErrors['pending'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($updateErrors['pending']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn-action-primary"><i class="bi bi-send"></i> Post update</button>
                        <p class="form-help" style="margin-top:0.6rem;">Sets the project's progress to this % and notifies the client.</p>
                    </form>
                    <?php endif; ?>

                    <div class="pu-feed">
                        <?php if (empty($updates)): ?>
                            <div class="pu-empty">
                                <i class="bi bi-chat-square-text"></i>
                                <p><?= $isClient ? 'No progress updates yet. Your freelancer’s reports will appear here.' : 'No updates yet. Post the first one to keep your client in the loop.' ?></p>
                            </div>
                        <?php else: ?>
                            <ol class="pu-timeline">
                                <?php foreach ($updates as $u): ?>
                                    <?php $uPct = (float)$u['progress']; $uPctTxt = (string)round($uPct, 2); ?>
                                    <li class="pu-item">
                                        <span class="pu-dot pu-health-<?= htmlspecialchars($u['health']) ?>" aria-hidden="true"></span>
                                        <div class="pu-item-head">
                                            <strong><?= $uPctTxt ?>% done</strong>
                                            <span class="pu-health pu-health-<?= htmlspecialchars($u['health']) ?>"><?= Project::HEALTH[$u['health']] ?? '' ?></span>
                                            <time datetime="<?= htmlspecialchars($u['created_at']) ?>"><?= date('M j, Y · g:i A', strtotime($u['created_at'])) ?></time>
                                        </div>
                                        <div class="progress-track pu-bar" role="img" aria-label="<?= $uPctTxt ?>% done, <?= round(100 - $uPct, 2) ?>% pending">
                                            <div class="progress-fill" style="width: <?= min(100, max(0, $uPct)) ?>%;"></div>
                                        </div>
                                        <p class="pu-text"><?= nl2br(htmlspecialchars($u['summary'])) ?></p>
                                        <?php if (!empty($u['pending'])): ?>
                                            <div class="pu-pending">
                                                <span><i class="bi bi-hourglass-split"></i> Still pending</span>
                                                <p><?= nl2br(htmlspecialchars($u['pending'])) ?></p>
                                            </div>
                                        <?php endif; ?>
                                        <span class="pu-author">by <?= htmlspecialchars($u['author_name']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

        </main>
    </div>
</div>

</body>
</html>
