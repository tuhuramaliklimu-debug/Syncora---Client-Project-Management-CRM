<?php
// app/views/tasks/_card.php — Reusable Kanban Card component
$isDone = ($task['status'] === 'completed');
$isOverdue = (!$isDone && !empty($task['due_date']) && strtotime($task['due_date']) < strtotime('today'));
?>
<div class="kanban-card">
    <div class="kanban-card-top">
        <span class="chip-priority chip-priority-<?= htmlspecialchars($task['priority']) ?>">
            <i class="bi bi-flag-fill" style="font-size:0.65rem;"></i>
            <?= ucfirst(htmlspecialchars($task['priority'])) ?>
        </span>

        <?php if (!empty($task['project_title'])): ?>
            <a href="<?= Auth::base('projects/' . $task['project_id']) ?>" class="project-chip" style="font-size:0.72rem;">
                <i class="bi bi-folder2"></i> <?= htmlspecialchars($task['project_title']) ?>
            </a>
        <?php endif; ?>
    </div>

    <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="kanban-card-title">
        <?= htmlspecialchars($task['title']) ?>
    </a>

    <?php if (!empty($task['description'])): ?>
        <p class="kanban-card-desc"><?= htmlspecialchars($task['description']) ?></p>
    <?php endif; ?>

    <div class="kanban-card-footer">
        <div>
            <?php if (!empty($task['due_date'])): ?>
                <span class="due-date-chip <?= $isOverdue ? 'overdue' : '' ?>" style="font-size:0.72rem;">
                    <i class="bi <?= $isOverdue ? 'bi-exclamation-circle-fill' : 'bi-calendar3' ?>"></i>
                    <?= date('M j', strtotime($task['due_date'])) ?>
                </span>
            <?php else: ?>
                <span style="color:var(--color-muted); font-size:0.72rem;">No deadline</span>
            <?php endif; ?>
        </div>

        <div class="kanban-move-actions">
            <!-- Quick Move Buttons (clients: read-only, none shown) -->
            <?php if (in_array(Auth::role(), ['client', 'customer'], true)): ?>
            <?php elseif ($task['status'] === 'to_do'): ?>
                <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" style="display:inline; margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $task['id'] ?>">
                    <input type="hidden" name="status" value="in_progress">
                    <button type="submit" class="btn-move-status" title="Start Progress">
                        Start <i class="bi bi-arrow-right"></i>
                    </button>
                </form>
            <?php elseif ($task['status'] === 'in_progress'): ?>
                <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" style="display:inline; margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $task['id'] ?>">
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn-move-status" style="background:#DCFCE7; color:#15803D; border-color:#BBF7D0;" title="Mark as Done">
                        Done <i class="bi bi-check-lg"></i>
                    </button>
                </form>
            <?php elseif ($task['status'] === 'completed'): ?>
                <form method="POST" action="<?= Auth::base('tasks/toggle') ?>" style="display:inline; margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $task['id'] ?>">
                    <input type="hidden" name="status" value="to_do">
                    <button type="submit" class="btn-move-status" title="Reopen Task">
                        <i class="bi bi-arrow-counterclockwise"></i> Reopen
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= Auth::base('tasks/view?id=' . $task['id']) ?>" class="btn-icon-sm" style="width:26px; height:26px; font-size:0.75rem;" title="View">
                <i class="bi bi-eye"></i>
            </a>
        </div>
    </div>
</div>
