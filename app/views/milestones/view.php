<?php
// app/views/milestones/view.php — Milestone Detail, Acceptance Criteria & Sign-off State

$milestoneId = (int)$milestone['id'];
$title       = htmlspecialchars($milestone['title']);
$stKey       = $milestone['status'] ?? 'pending';
$isDone      = ($stKey === 'completed');
$isOverdue   = (!empty($milestone['target_date']) && $milestone['target_date'] < date('Y-m-d') && !$isDone);
$isDueSoon   = (!empty($milestone['target_date']) && !$isOverdue && !$isDone && $milestone['target_date'] <= date('Y-m-d', strtotime('+7 days')));
$effectiveStatus = $isOverdue ? 'overdue' : $stKey;

$targetFormatted = !empty($milestone['target_date']) ? date('M j, Y', strtotime($milestone['target_date'])) : 'No date set';
$completedFormatted = !empty($milestone['completed_at']) ? date('M j, Y, g:i a', strtotime($milestone['completed_at'])) : null;

// Countdown calculation
if (!empty($milestone['target_date'])) {
    $dObj = new DateTime($milestone['target_date']);
    $now = new DateTime();
    $diff = $now->diff($dObj);
    if ($isOverdue) {
        $daysMsg = $diff->days . ' days overdue';
    } else {
        $daysMsg = $diff->days . ' days remaining';
    }
} else {
    $daysMsg = 'Open schedule';
}

$isClient = Auth::role() === 'client' || Auth::role() === 'customer';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> — Milestone Details — Syncora</title>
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

            <!-- Navigation Breadcrumb -->
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="<?= Auth::base('milestones') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-arrow-left"></i> All Milestones
                </a>
                <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-folder2-open"></i> Project Workspace
                </a>
            </div>

            <!-- Milestone Hero Card -->
            <div class="client-hero-card">
                <div class="client-hero-info">
                    <div class="client-hero-avatar" style="background:linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); color:#D97706; border:1px solid #FDE68A;">
                        <i class="bi bi-flag-fill"></i>
                    </div>
                    <div class="client-hero-meta">
                        <div style="font-size:0.82rem; color:#64748B; margin-bottom:0.25rem;">
                            <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>" style="color:var(--color-primary); font-weight:600; text-decoration:none;">
                                <i class="bi bi-folder2-open"></i> <?= htmlspecialchars($milestone['project_title']) ?>
                            </a>
                            <span style="color:#CBD5E1; margin:0 4px;">&bull;</span>
                            <span>Client: <?= htmlspecialchars($milestone['client_name']) ?></span>
                        </div>

                        <h1 style="<?= $isDone ? 'text-decoration:line-through; color:#64748B;' : '' ?>">
                            <?= $title ?>
                        </h1>

                        <div class="client-hero-tags">
                            <span class="badge-milestone-status badge-ms-<?= $effectiveStatus ?>">
                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                <?= Milestone::STATUSES[$effectiveStatus] ?? ucfirst($effectiveStatus) ?>
                            </span>

                            <span class="deadline-chip <?= $isOverdue ? 'deadline-chip-overdue' : ($isDone ? 'deadline-chip-completed' : '') ?>">
                                <i class="bi <?= $isDone ? 'bi-check-circle-fill' : ($isOverdue ? 'bi-exclamation-octagon-fill' : 'bi-calendar3') ?>"></i>
                                <span>Target: <?= $targetFormatted ?> (<?= $isDone ? 'Achieved' : $daysMsg ?>)</span>
                            </span>

                            <span style="font-size:0.8rem; color:var(--color-muted);">
                                Milestone #<?= $milestoneId ?> &bull; Lead: <?= htmlspecialchars($milestone['owner_name']) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="module-actions">
                    <?php if (!$isClient): ?>
                        <!-- Quick Cycle Button -->
                        <form method="POST" action="<?= Auth::base('milestones/toggle') ?>" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="id" value="<?= $milestoneId ?>">
                            <input type="hidden" name="redirect" value="milestones/view?id=<?= $milestoneId ?>">
                            <button type="submit" class="btn-action-primary" style="<?= $isDone ? 'background:#059669; border-color:#059669;' : '' ?>">
                                <i class="bi <?= $isDone ? 'bi-arrow-counterclockwise' : 'bi-check2-circle' ?>"></i>
                                <span><?= $isDone ? 'Reopen Milestone' : 'Mark Achieved' ?></span>
                            </button>
                        </form>

                        <a href="<?= Auth::base('milestones/edit?id=' . $milestoneId) ?>" class="btn-secondary">
                            <i class="bi bi-pencil"></i> Edit
                        </a>

                        <form method="POST" action="<?= Auth::base('milestones/delete') ?>" style="display:inline; margin:0;"
                              onsubmit="return confirm('Permanently delete milestone \'<?= htmlspecialchars(addslashes($milestone['title'])) ?>\'?');">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="id" value="<?= $milestoneId ?>">
                            <button type="submit" class="btn-icon-sm btn-delete" title="Delete Milestone" style="width:38px; height:38px;">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Two Column Overview: Milestone Criteria & Project Info -->
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:1.5rem; margin-bottom:2rem;">
                
                <!-- Left: Scope & Deliverable Criteria -->
                <div class="profile-card">
                    <div class="profile-card-header" style="justify-content: space-between;">
                        <h3><i class="bi bi-card-checklist"></i> Deliverables & Acceptance Criteria</h3>
                        <?php if (!$isClient): ?>
                        <a href="<?= Auth::base('milestones/edit?id=' . $milestoneId) ?>" class="btn-secondary" style="font-size:0.78rem; padding:0.25rem 0.6rem;">
                            <i class="bi bi-pencil"></i> Edit Criteria
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="profile-card-body">
                        <?php if (!empty($milestone['description'])): ?>
                            <div style="font-size:0.92rem; line-height:1.7; color:#334155; white-space:pre-wrap;"><?= htmlspecialchars($milestone['description']) ?></div>
                        <?php else: ?>
                            <p style="color:#94A3B8; font-style:italic; margin:0;">No specific acceptance criteria or deliverables notes defined for this milestone.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Schedule & Parent Project Card -->
                <div style="display:flex; flex-direction:column; gap:1.5rem;">
                    
                    <!-- Milestone Schedule Info -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h3><i class="bi bi-calendar-event"></i> Schedule Overview</h3>
                        </div>
                        <div class="profile-card-body">
                            <div class="info-row">
                                <span class="info-label">Status</span>
                                <span class="info-value">
                                    <span class="badge-milestone-status badge-ms-<?= $effectiveStatus ?>">
                                        <?= Milestone::STATUSES[$effectiveStatus] ?? ucfirst($effectiveStatus) ?>
                                    </span>
                                </span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Target Date</span>
                                <span class="info-value" style="font-weight:600; color:#1E293B;">
                                    <?= $targetFormatted ?>
                                </span>
                            </div>

                            <?php if ($completedFormatted): ?>
                            <div class="info-row">
                                <span class="info-label">Achieved At</span>
                                <span class="info-value" style="color:#059669; font-weight:600;">
                                    <i class="bi bi-check-circle-fill"></i> <?= $completedFormatted ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <div class="info-row">
                                <span class="info-label">Created</span>
                                <span class="info-value">
                                    <?= date('M j, Y', strtotime($milestone['created_at'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Parent Project Card -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h3><i class="bi bi-folder2-open"></i> Parent Project</h3>
                        </div>
                        <div class="profile-card-body">
                            <div class="info-row">
                                <span class="info-label">Project</span>
                                <span class="info-value">
                                    <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>" style="color:var(--color-primary); font-weight:600; text-decoration:none;">
                                        <?= htmlspecialchars($milestone['project_title']) ?>
                                    </a>
                                </span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Client</span>
                                <span class="info-value"><?= htmlspecialchars($milestone['client_name']) ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Project Progress</span>
                                <span class="info-value">
                                    <?= number_format((float)$milestone['project_progress'], 0) ?>%
                                </span>
                            </div>

                            <div style="margin-top:0.75rem;">
                                <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>" class="btn-secondary" style="width:100%; justify-content:center; font-size:0.82rem;">
                                    Open Project Workspace &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </main>
    </div>
</div>

</body>
</html>
