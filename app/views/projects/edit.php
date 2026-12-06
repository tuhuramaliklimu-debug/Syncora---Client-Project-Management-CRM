<?php
// app/views/projects/edit.php — Edit Project Form

$projectId = (int)$project['id'];
$val = function(string $key, string $default = '') use ($old): string {
    return htmlspecialchars($old[$key] ?? $default);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project #<?= $projectId ?> — <?= htmlspecialchars($project['title']) ?> — Syncora</title>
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
            <!-- Navigation Breadcrumb Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem;">
                        <a href="<?= Auth::base('projects/view?id=' . $projectId) ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-arrow-left"></i> View Project
                        </a>
                        <a href="<?= Auth::base('projects') ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            All Projects
                        </a>
                    </div>
                    <h1>Edit Project: <?= htmlspecialchars($project['title']) ?></h1>
                    <p>Modify workspace parameters, budgets, deadlines, and delivery milestones.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card" style="max-width: 860px;">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square" style="color:var(--color-primary); margin-right:6px;"></i> Update Project Information</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked with <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('projects/edit') ?>" class="form-card-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $projectId ?>">

                    <!-- 1. Client & Title -->
                    <div class="form-section-title"><i class="bi bi-card-heading"></i> Identification & Client</div>

                    <div class="form-group">
                        <label class="form-label" for="projectTitle">
                            Project Title <span class="required-star">*</span>
                        </label>
                        <input type="text" id="projectTitle" name="title" 
                               class="form-input <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                               value="<?= $val('title') ?>" required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="clientId">
                                Client Organization <span class="required-star">*</span>
                            </label>
                            <select id="clientId" name="client_id" class="form-select <?= isset($errors['client_id']) ? 'is-invalid' : '' ?>" required>
                                <option value="">Select a client...</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?= $cl['id'] ?>" <?= (string)($old['client_id'] ?? '') === (string)$cl['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cl['name']) ?> <?= !empty($cl['company_name']) ? '(' . htmlspecialchars($cl['company_name']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['client_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['client_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="budget">Total Project Budget (<?= htmlspecialchars(Money::symbol()) ?>)</label>
                            <div style="position:relative;">
                                <span style="position:absolute; left:0.85rem; top:50%; transform:translateY(-50%); font-weight:600; color:var(--color-muted);"><?= htmlspecialchars(Money::symbol()) ?></span>
                                <input type="number" id="budget" name="budget" step="0.01" min="0"
                                       class="form-input <?= isset($errors['budget']) ? 'is-invalid' : '' ?>" 
                                       style="padding-left: 2rem;"
                                       value="<?= $val('budget', '0.00') ?>">
                            </div>
                            <?php if (isset($errors['budget'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['budget']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 2. Timeline & Status -->
                    <div class="form-section-title"><i class="bi bi-calendar3"></i> Timeline & Lifecycle</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="startDate">Start Date</label>
                            <input type="date" id="startDate" name="start_date" 
                                   class="form-input" 
                                   value="<?= $val('start_date') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="deadline">Target Deadline</label>
                            <input type="date" id="deadline" name="deadline" 
                                   class="form-input <?= isset($errors['deadline']) ? 'is-invalid' : '' ?>" 
                                   value="<?= $val('deadline') ?>">
                            <?php if (isset($errors['deadline'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['deadline']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="status">Project Status</label>
                            <select id="status" name="status" class="form-select">
                                <?php foreach (Project::STATUSES as $stKey => $stLabel): ?>
                                    <option value="<?= $stKey ?>" <?= ($old['status'] ?? 'planning') === $stKey ? 'selected' : '' ?>>
                                        <?= $stLabel ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="progress">Progress Percentage (%)</label>
                            <div style="display:flex; align-items:center; gap:0.75rem;">
                                <input type="number" id="progress" name="progress" min="0" max="100" step="0.1"
                                       class="form-input" style="max-width:120px;"
                                       value="<?= $val('progress', '0') ?>">
                                <span style="font-size:0.85rem; color:var(--color-muted);">%</span>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Scope & Objectives -->
                    <div class="form-section-title"><i class="bi bi-file-text"></i> Scope & Requirements</div>

                    <div class="form-group">
                        <label class="form-label" for="description">Project Description & Objectives</label>
                        <textarea id="description" name="description" class="form-textarea" rows="4"><?= $val('description') ?></textarea>
                    </div>

                    <!-- Form Footer Buttons -->
                    <div class="form-footer">
                        <a href="<?= Auth::base('projects/view?id=' . $projectId) ?>" class="btn-secondary">Cancel</a>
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
