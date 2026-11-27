<?php
// app/views/milestones/edit.php — Edit Milestone Form

$milestoneId = (int)$milestone['id'];
$val = function(string $key, string $default = '') use ($old): string {
    return htmlspecialchars($old[$key] ?? $default);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Milestone #<?= $milestoneId ?> — <?= htmlspecialchars($milestone['title']) ?> — Syncora</title>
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
            <!-- Navigation Breadcrumb Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem;">
                        <a href="<?= Auth::base('milestones/view?id=' . $milestoneId) ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-arrow-left"></i> View Milestone
                        </a>
                        <a href="<?= Auth::base('milestones') ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            All Milestones
                        </a>
                    </div>
                    <h1>Edit Milestone: <?= htmlspecialchars($milestone['title']) ?></h1>
                    <p>Modify target dates, parent project assignment, deliverables, and sign-off status.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card" style="max-width: 860px;">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square" style="color:var(--color-primary); margin-right:6px;"></i> Update Milestone Parameters</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked with <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('milestones/edit') ?>" class="form-card-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $milestoneId ?>">

                    <!-- 1. Milestone & Project Identification -->
                    <div class="form-section-title"><i class="bi bi-card-heading"></i> Identification & Parent Project</div>

                    <div class="form-group">
                        <label class="form-label" for="milestoneTitle">
                            Milestone Title <span class="required-star">*</span>
                        </label>
                        <input type="text" id="milestoneTitle" name="title" 
                               class="form-input <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                               value="<?= $val('title') ?>" required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="projectId">
                                Parent Project <span class="required-star">*</span>
                            </label>
                            <select id="projectId" name="project_id" class="form-select <?= isset($errors['project_id']) ? 'is-invalid' : '' ?>" required>
                                <option value="">Select a project...</option>
                                <?php foreach ($projects as $pr): ?>
                                    <option value="<?= $pr['id'] ?>" <?= (string)($old['project_id'] ?? '') === (string)$pr['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pr['title']) ?> (<?= htmlspecialchars($pr['client_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['project_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['project_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="targetDate">Target Completion Date</label>
                            <input type="date" id="targetDate" name="target_date" 
                                   class="form-input" 
                                   value="<?= $val('target_date') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="status">Milestone Status</label>
                            <select id="status" name="status" class="form-select">
                                <?php foreach (Milestone::STATUSES as $stKey => $stLabel): ?>
                                    <option value="<?= $stKey ?>" <?= ($old['status'] ?? 'pending') === $stKey ? 'selected' : '' ?>>
                                        <?= $stLabel ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- 2. Scope & Criteria -->
                    <div class="form-section-title"><i class="bi bi-card-checklist"></i> Acceptance Criteria & Scope</div>

                    <div class="form-group">
                        <label class="form-label" for="description">Deliverable Description & Requirements</label>
                        <textarea id="description" name="description" class="form-textarea" rows="4"><?= $val('description') ?></textarea>
                    </div>

                    <!-- Form Footer Buttons -->
                    <div class="form-footer">
                        <a href="<?= Auth::base('milestones/view?id=' . $milestoneId) ?>" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-action-primary">
                            <i class="bi bi-check-lg"></i>
                            <span>Save Changes</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

</body>
</html>
