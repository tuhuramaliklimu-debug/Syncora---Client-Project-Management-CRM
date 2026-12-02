<?php
// app/views/invoices/create.php — new invoice
//
// Provided by InvoiceController::create()/store(): $projects, $old, $errors

$pageTitle = 'New Invoice';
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

            <div class="module-header">
                <div class="module-title-group">
                    <a href="<?= Auth::base('invoices') ?>" class="btn-secondary inv-back">
                        <i class="bi bi-arrow-left"></i> Back to Invoices
                    </a>
                    <h1>New Invoice</h1>
                    <p>Bill a client for project work. The invoice number is assigned automatically and the client is notified.</p>
                </div>
            </div>

            <?php if (!$projects): ?>
                <div class="inv-empty">
                    <div class="inv-empty-icon"><i class="bi bi-folder-x"></i></div>
                    <h3>No projects to invoice</h3>
                    <p>Invoices are raised against a project. Create a project first.</p>
                    <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary"><i class="bi bi-plus-lg"></i> <span>New Project</span></a>
                </div>
            <?php else: ?>
                <div class="form-card inv-form-card">
                    <div class="form-card-header">
                        <h2><i class="bi bi-receipt" style="color:var(--color-primary); margin-right:6px;"></i> Invoice Details</h2>
                        <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked <span class="required-star">*</span> are required</span>
                    </div>

                    <form method="POST" action="<?= Auth::base('invoices/create') ?>" class="form-card-body" data-loading>
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

                        <div class="form-group">
                            <label class="form-label" for="invProject">Project <span class="required-star">*</span></label>
                            <select id="invProject" name="project_id" required data-project-select
                                    class="form-select <?= isset($errors['project_id']) ? 'is-invalid' : '' ?>">
                                <option value="">Select a project...</option>
                                <?php foreach ($projects as $pr): ?>
                                    <option value="<?= (int)$pr['id'] ?>"
                                            data-client="<?= htmlspecialchars($pr['client_name']) ?>"
                                            data-budget="<?= htmlspecialchars(Money::format((float)$pr['budget'])) ?>"
                                            data-invoiced="<?= htmlspecialchars(Money::format((float)$pr['invoiced'])) ?>"
                                            <?= (string)$old['project_id'] === (string)$pr['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pr['title']) ?> — <?= htmlspecialchars($pr['client_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['project_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['project_id']) ?></div>
                            <?php endif; ?>
                            <p class="inv-muted inv-project-hint" data-project-hint></p>
                        </div>

                        <?php require __DIR__ . '/_form.php'; ?>

                        <div class="form-footer">
                            <a href="<?= Auth::base('invoices') ?>" class="btn-secondary">Cancel</a>
                            <button type="submit" class="btn-action-primary">
                                <i class="bi bi-check-lg"></i>
                                <span>Create Invoice</span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
