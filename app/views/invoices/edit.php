<?php
// app/views/invoices/edit.php — edit invoice dates, line items, tax and notes
//
// Provided by InvoiceController::edit()/update(): $invoice, $old, $errors

$pageTitle = 'Edit ' . $invoice['invoice_number'];
$invoiceId = (int)$invoice['id'];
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
            <div class="module-header">
                <div class="module-title-group">
                    <a href="<?= Auth::base('invoices/view?id=' . $invoiceId) ?>" class="btn-secondary inv-back">
                        <i class="bi bi-arrow-left"></i> Back to Invoice
                    </a>
                    <h1>Edit <?= htmlspecialchars($invoice['invoice_number']) ?></h1>
                    <p>
                        <?= htmlspecialchars($invoice['project_title']) ?> · <?= htmlspecialchars($invoice['client_name']) ?>
                        <?php if ((float)$invoice['paid_amount'] > 0): ?>
                            · <?= Money::format((float)$invoice['paid_amount']) ?> already paid, so the total can't go below that.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="form-card inv-form-card">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square" style="color:var(--color-primary); margin-right:6px;"></i> Invoice Details</h2>
                </div>

                <form method="POST" action="<?= Auth::base('invoices/edit') ?>" class="form-card-body" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $invoiceId ?>">

                    <?php require __DIR__ . '/_form.php'; ?>

                    <div class="form-footer">
                        <a href="<?= Auth::base('invoices/view?id=' . $invoiceId) ?>" class="btn-secondary">Cancel</a>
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
