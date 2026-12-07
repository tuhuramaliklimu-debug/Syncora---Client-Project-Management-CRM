<?php
// app/views/scope_guard/create.php — client submits a change request
//
// Provided by ScopeGuardController::create()/store(): $projects, $old, $errors

$pageTitle = 'New Change Request';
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
                <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary sg-back">
                    <i class="bi bi-arrow-left"></i> Back to ScopeGuard
                </a>
            </div>

            <section class="sg-hero sg-hero-compact">
                <div class="sg-hero-copy">
                    <span class="sg-eyebrow"><i class="bi bi-shield-plus"></i> Step 1 of 5</span>
                    <h1>New Change Request</h1>
                    <p>Describe the additional work. Your freelancer will reply with the extra cost and time, and nothing on the project changes until you approve it.</p>
                </div>
            </section>

            <?php if (!$projects): ?>
                <div class="sg-empty">
                    <div class="sg-empty-icon"><i class="bi bi-folder-x"></i></div>
                    <h3>No active projects</h3>
                    <p>Change requests can only be raised on your projects that are still in progress.
                       If you expected to see a project here, ask your freelancer to link your account
                       (the email you signed up with) to your client profile
                       under <strong>Clients → Edit → Link Portal Login</strong>.</p>
                    <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary">Back to ScopeGuard</a>
                </div>
            <?php else: ?>
                <div class="sg-form-layout">
                <div class="form-card sg-form-card">
                    <div class="form-card-header">
                        <h2><i class="bi bi-shield-plus"></i> Request Details</h2>
                        <span class="sg-muted">Fields marked <span class="required-star">*</span> are required</span>
                    </div>

                    <form method="POST" action="<?= Auth::base('scope-guard/create') ?>" enctype="multipart/form-data"
                          class="form-card-body" data-loading>
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= FileUpload::MAX_BYTES ?>">

                        <div class="form-group">
                            <label class="form-label" for="sgProject">Project <span class="required-star">*</span></label>
                            <select id="sgProject" name="project_id" required
                                    class="form-select <?= isset($errors['project_id']) ? 'is-invalid' : '' ?>">
                                <option value="">Select a project...</option>
                                <?php foreach ($projects as $pr): ?>
                                    <option value="<?= (int)$pr['id'] ?>" <?= (string)($old['project_id'] ?? '') === (string)$pr['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pr['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['project_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['project_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php require __DIR__ . '/_form.php'; ?>

                        <div class="form-group">
                            <label class="form-label" for="sgAttachment">Reference attachment <span class="sg-optional">(optional)</span></label>
                            <input type="file" id="sgAttachment" name="attachment"
                                   class="form-input <?= isset($errors['attachment']) ? 'is-invalid' : '' ?>"
                                   accept="<?= FileUpload::acceptAttribute() ?>"
                                   data-max-bytes="<?= FileUpload::MAX_BYTES ?>">
                            <span class="sg-muted">PDF, image, Word, Excel, text or CSV — up to 5 MB. Only you and your freelancer can download it.</span>
                            <?php if (isset($errors['attachment'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['attachment']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-footer">
                            <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary">Cancel</a>
                            <button type="submit" class="btn-action-primary">
                                <i class="bi bi-send"></i>
                                <span>Submit Request</span>
                            </button>
                        </div>
                    </form>
                </div>

                <aside class="sg-next" aria-labelledby="sgNextTitle">
                    <h2 id="sgNextTitle"><i class="bi bi-signpost-split"></i> What happens next</h2>
                    <ol>
                        <li><strong>Your freelancer reviews it</strong><span>You'll see when they open the request.</span></li>
                        <li><strong>They estimate cost &amp; time</strong><span>With an explanation of the extra work.</span></li>
                        <li><strong>You approve or reject</strong><span>You're notified as soon as the estimate arrives.</span></li>
                        <li><strong>The project updates</strong><span>Budget and deadline change only if you approve.</span></li>
                    </ol>
                    <p class="sg-next-note"><i class="bi bi-shield-check"></i> Until then, the project's budget and deadline stay exactly as agreed.</p>
                </aside>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
