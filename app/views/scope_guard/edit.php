<?php
// app/views/scope_guard/edit.php — client edits a request that has not been estimated yet
//
// Provided by ScopeGuardController::edit()/update(): $request, $old, $errors

$pageTitle = 'Edit Change Request';
$requestId = (int)$request['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/_head.php'; ?>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <div class="sg-toolbar-links">
                <a href="<?= Auth::base('scope-guard/view?id=' . $requestId) ?>" class="btn-secondary sg-back">
                    <i class="bi bi-arrow-left"></i> Back to Request
                </a>
            </div>

            <section class="sg-hero sg-hero-compact">
                <div class="sg-hero-copy">
                    <span class="sg-eyebrow"><i class="bi bi-pencil-square"></i> Editable until an estimate is sent</span>
                    <h1>Edit Change Request</h1>
                    <p>
                        Project: <strong><?= htmlspecialchars($request['project_title']) ?></strong>.
                        You can edit this request until the freelancer sends an estimate.
                    </p>
                </div>
                <?php require __DIR__ . '/_track.php'; ?>
            </section>

            <div class="form-card sg-form-card">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square"></i> Request Details</h2>
                </div>

                <form method="POST" action="<?= Auth::base('scope-guard/edit') ?>" class="form-card-body" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $requestId ?>">

                    <?php require __DIR__ . '/_form.php'; ?>

                    <?php if (!empty($request['attachment_name'])): ?>
                        <p class="sg-muted">
                            <i class="bi bi-paperclip"></i> Attachment: <?= htmlspecialchars($request['attachment_name']) ?>.
                            To replace it, withdraw this request and submit a new one.
                        </p>
                    <?php endif; ?>

                    <div class="form-footer">
                        <a href="<?= Auth::base('scope-guard/view?id=' . $requestId) ?>" class="btn-secondary">Cancel</a>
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
