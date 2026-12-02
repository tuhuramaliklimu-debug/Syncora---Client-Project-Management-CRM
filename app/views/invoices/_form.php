<?php
// app/views/invoices/_form.php — dates, line items, tax and notes (shared by create and edit).
// Expects $old (array) and $errors (array). Totals shown here are a live preview;
// the server recalculates everything on save.

$esc      = fn($v): string => htmlspecialchars((string)$v);
$fieldErr = function (string $key) use ($errors): void {
    if (isset($errors[$key]) && is_string($errors[$key])) {
        echo '<div class="invalid-feedback">' . htmlspecialchars($errors[$key]) . '</div>';
    }
};
$itemRows = $old['items'] ?: [['description' => '', 'quantity' => '1', 'unit_price' => '']];
?>
<div class="form-row">
    <div class="form-group">
        <label class="form-label" for="invIssue">Issue date <span class="required-star">*</span></label>
        <input type="date" id="invIssue" name="issue_date" required
               class="form-input <?= isset($errors['issue_date']) ? 'is-invalid' : '' ?>" value="<?= $esc($old['issue_date']) ?>">
        <?php $fieldErr('issue_date'); ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="invDue">Due date <span class="required-star">*</span></label>
        <input type="date" id="invDue" name="due_date" required
               class="form-input <?= isset($errors['due_date']) ? 'is-invalid' : '' ?>" value="<?= $esc($old['due_date']) ?>">
        <?php $fieldErr('due_date'); ?>
    </div>
</div>

<div class="form-section-title"><i class="bi bi-list-ul"></i> Line items</div>

<?php if (!empty($errors['items'])): ?>
    <div class="form-error-box" role="alert">
        <?php foreach ((array)$errors['items'] as $msg): ?>
            <div><?= htmlspecialchars($msg) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="inv-items" data-items data-currency="<?= $esc(Money::symbol()) ?>">
    <div class="inv-items-head" aria-hidden="true">
        <span>Description</span><span>Qty</span><span>Unit price</span><span>Amount</span><span></span>
    </div>
    <div class="inv-items-body" data-items-body>
        <?php foreach ($itemRows as $n => $item): ?>
            <div class="inv-item-row" data-item-row>
                <label class="inv-cell inv-cell-desc">
                    <span class="inv-cell-label">Description</span>
                    <input type="text" name="items[<?= $n ?>][description]" class="form-input" maxlength="255"
                           placeholder="e.g. Checkout page development" value="<?= $esc($item['description']) ?>">
                </label>
                <label class="inv-cell">
                    <span class="inv-cell-label">Qty</span>
                    <input type="number" name="items[<?= $n ?>][quantity]" class="form-input" min="0.01" max="99999.99" step="0.01"
                           value="<?= $esc($item['quantity']) ?>" data-qty>
                </label>
                <label class="inv-cell">
                    <span class="inv-cell-label">Unit price</span>
                    <input type="number" name="items[<?= $n ?>][unit_price]" class="form-input" min="0" max="99999999.99" step="0.01"
                           placeholder="0.00" value="<?= $esc($item['unit_price']) ?>" data-price>
                </label>
                <div class="inv-cell inv-cell-amount">
                    <span class="inv-cell-label">Amount</span>
                    <span data-line-total>—</span>
                </div>
                <button type="button" class="btn-icon-sm btn-delete inv-remove" title="Remove line" aria-label="Remove line" data-remove-item>
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn-secondary inv-add" data-add-item>
        <i class="bi bi-plus-lg"></i> Add line item
    </button>
</div>

<div class="inv-form-bottom">
    <div class="form-group inv-notes">
        <label class="form-label" for="invNotes">Notes / payment instructions <span class="inv-optional">(optional)</span></label>
        <textarea id="invNotes" name="notes" rows="4" maxlength="2000"
                  class="form-textarea <?= isset($errors['notes']) ? 'is-invalid' : '' ?>"
                  placeholder="e.g. Pay by bank transfer to … or bKash 01XXXXXXXXX. Thank you!"><?= $esc($old['notes']) ?></textarea>
        <?php $fieldErr('notes'); ?>
    </div>

    <div class="inv-totals-box" aria-live="polite">
        <div class="inv-total-row"><span>Subtotal</span><strong data-subtotal>—</strong></div>
        <div class="inv-total-row inv-tax-row">
            <label for="invTax">Tax (%)</label>
            <input type="number" id="invTax" name="tax_rate" min="0" max="100" step="0.01" data-tax
                   class="form-input <?= isset($errors['tax_rate']) ? 'is-invalid' : '' ?>" value="<?= $esc($old['tax_rate']) ?>">
            <strong data-tax-amount>—</strong>
        </div>
        <?php $fieldErr('tax_rate'); ?>
        <div class="inv-total-row inv-grand"><span>Total</span><strong data-total>—</strong></div>
    </div>
</div>

<template data-item-template>
    <div class="inv-item-row" data-item-row>
        <label class="inv-cell inv-cell-desc">
            <span class="inv-cell-label">Description</span>
            <input type="text" name="items[__N__][description]" class="form-input" maxlength="255" placeholder="Item or service">
        </label>
        <label class="inv-cell">
            <span class="inv-cell-label">Qty</span>
            <input type="number" name="items[__N__][quantity]" class="form-input" min="0.01" max="99999.99" step="0.01" value="1" data-qty>
        </label>
        <label class="inv-cell">
            <span class="inv-cell-label">Unit price</span>
            <input type="number" name="items[__N__][unit_price]" class="form-input" min="0" max="99999999.99" step="0.01" placeholder="0.00" data-price>
        </label>
        <div class="inv-cell inv-cell-amount">
            <span class="inv-cell-label">Amount</span>
            <span data-line-total>—</span>
        </div>
        <button type="button" class="btn-icon-sm btn-delete inv-remove" title="Remove line" aria-label="Remove line" data-remove-item>
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</template>
