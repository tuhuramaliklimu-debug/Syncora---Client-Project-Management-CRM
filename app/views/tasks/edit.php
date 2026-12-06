<?php
// app/views/tasks/edit.php — Edit Task Form

$val = function(string $key, string $default = '') use ($old): string {
    return htmlspecialchars($old[$key] ?? $default);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Task: <?= htmlspecialchars($task['title']) ?> — Syncora</title>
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
            <!-- Navigation Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem;">
                        <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-arrow-left"></i> Back to Task
                        </a>
                        <a href="<?= Auth::base('tasks') ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-list-task"></i> All Tasks
                        </a>
                    </div>
                    <h1>Edit Task: <?= htmlspecialchars($task['title']) ?></h1>
                    <p>Modify task status, assignees, deadlines, and project associations.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card" style="max-width: 820px;">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square" style="color:var(--color-primary); margin-right:6px;"></i> Edit Details</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked with <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('tasks/edit') ?>" class="form-card-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $task['id'] ?>">

                    <!-- 1. General Info -->
                    <div class="form-section-title"><i class="bi bi-card-heading"></i> Task Title & Parent Project</div>

                    <div class="form-group">
                        <label class="form-label" for="taskTitle">
                            Task Title <span class="required-star">*</span>
                        </label>
                        <input type="text" id="taskTitle" name="title" 
                               class="form-input <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                               value="<?= $val('title') ?>" required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row">
                        <!-- Project Association -->
                        <div class="form-group">
                            <label class="form-label" for="taskProject">Associate with Project (Optional)</label>
                            <select id="taskProject" name="project_id" class="form-select">
                                <option value="">-- Standalone / General Task --</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $val('project_id') == $p['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['title']) ?> <?= !empty($p['client_name']) ? '(' . htmlspecialchars($p['client_name']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['project_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['project_id']) ?></div><?php endif; ?>
                        </div>

                        <!-- Assignee -->
                        <div class="form-group">
                            <label class="form-label" for="taskAssignee">Assign To</label>
                            <select id="taskAssignee" name="assigned_to" class="form-select">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $val('assigned_to') == $u['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['name']) ?> (<?= ucfirst($u['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- 2. Priority, Status & Deadline -->
                    <div class="form-section-title"><i class="bi bi-sliders"></i> Priority & Timeline</div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label class="form-label" for="taskPriority">Priority</label>
                            <select id="taskPriority" name="priority" class="form-select">
                                <option value="low" <?= $val('priority') === 'low' ? 'selected' : '' ?>>Low</option>
                                <option value="medium" <?= $val('priority') === 'medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="high" <?= $val('priority') === 'high' ? 'selected' : '' ?>>High</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="taskStatus">Status</label>
                            <select id="taskStatus" name="status" class="form-select">
                                <option value="to_do" <?= $val('status') === 'to_do' ? 'selected' : '' ?>>To Do</option>
                                <option value="in_progress" <?= $val('status') === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="completed" <?= $val('status') === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="taskDueDate">Due Date</label>
                            <input type="date" id="taskDueDate" name="due_date" 
                                   class="form-input" 
                                   value="<?= $val('due_date') ?>">
                        </div>
                    </div>

                    <!-- 3. Description -->
                    <div class="form-section-title"><i class="bi bi-text-paragraph"></i> Task Scope & Notes</div>

                    <div class="form-group">
                        <label class="form-label" for="taskDesc">Description / Acceptance Criteria</label>
                        <textarea id="taskDesc" name="description" rows="4" class="form-textarea"><?= $val('description') ?></textarea>
                    </div>

                    <!-- Form Footer -->
                    <div class="form-footer">
                        <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="btn-secondary">
                            <i class="bi bi-x"></i> Cancel
                        </a>
                        <button type="submit" class="btn-action-primary">
                            <i class="bi bi-check-lg"></i>
                            <span>Update Task</span>
                        </button>
                    </div>
                </form>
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
