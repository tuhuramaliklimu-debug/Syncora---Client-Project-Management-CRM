<?php
// app/views/forms/index.php — Forms list. Provided by FormController::index(): $forms, $isClient
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $pageTitle = 'Forms'; require __DIR__ . '/_head.php'; ?>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <div class="module-header">
                <div class="module-title-group">
                    <h1>Forms</h1>
                    <p><?= $isClient
                        ? 'Questionnaires from your freelancer. Fill them in so they have everything they need.'
                        : 'Client onboarding forms and project surveys. Ask your AI assistant to create one, review it here, then publish it.' ?></p>
                </div>
                <?php if (!$isClient): ?>
                    <a href="<?= Auth::base('profile#mcp') ?>" class="btn-secondary"><i class="bi bi-robot"></i> <span>Connect an AI assistant</span></a>
                <?php endif; ?>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h2 class="table-card-title">
                        <i class="bi bi-ui-checks" style="color:var(--color-primary);"></i>
                        <span><?= $isClient ? 'Your forms' : 'All forms' ?> (<?= count($forms) ?>)</span>
                    </h2>
                </div>

                <?php if (!$forms): ?>
                    <div class="empty-state">
                        <i class="bi bi-ui-checks"></i>
                        <div class="empty-state-title">No forms yet</div>
                        <p class="empty-state-desc">
                            <?php if ($isClient): ?>
                                When your freelancer publishes a form for you, it will appear here.
                            <?php else: ?>
                                Ask your AI assistant something like: <em>"Create a project requirement form for a website client:
                                business name, target audience, preferred colours, required pages, budget and deadline."</em>
                                It is saved here as a draft for you to review.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Form</th>
                                    <th><?= $isClient ? 'From' : 'Status' ?></th>
                                    <th><?= $isClient ? 'Your answer' : 'Responses' ?></th>
                                    <th>Created</th>
                                    <th style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($forms as $f): ?>
                                <tr>
                                    <td>
                                        <div class="fm-title"><?= $e($f['title']) ?></div>
                                        <?php if ($f['description']): ?>
                                            <div class="client-company-sub"><?= $e(mb_strimwidth($f['description'], 0, 90, '…')) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($isClient): ?>
                                        <td><?= $e($f['owner_name']) ?></td>
                                        <td><span class="fm-badge fm-badge-<?= $f['submitted'] ? 'published' : 'draft' ?>"><?= $f['submitted'] ? 'Sent' : 'Waiting for you' ?></span></td>
                                    <?php else: ?>
                                        <td><span class="fm-badge fm-badge-<?= $e($f['status']) ?>"><?= FormTemplate::STATUSES[$f['status']] ?></span></td>
                                        <td><?= (int)$f['responses'] ?></td>
                                    <?php endif; ?>
                                    <td><?= date('M j, Y', strtotime($f['created_at'])) ?></td>
                                    <td style="text-align:right;">
                                        <a href="<?= Auth::base('forms/view?id=' . (int)$f['id']) ?>" class="btn-secondary">
                                            <?= $isClient ? ($f['submitted'] ? 'View' : 'Fill in') : 'Open' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
function toggleSidebar() { document.getElementById('appSidebar').classList.toggle('open'); }
</script>
</body>
</html>
