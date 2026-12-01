<?php
// app/views/scope_guard/_form.php — request fields shared by create and edit.
// Expects $old (array) and $errors (array).

$fieldValue = fn(string $key): string => htmlspecialchars((string)($old[$key] ?? ''));

$fieldError = function (string $key) use ($errors): void {
    if (isset($errors[$key])) {
        echo '<div class="invalid-feedback">' . htmlspecialchars($errors[$key]) . '</div>';
    }
};
?>
<div class="form-group">
    <label class="form-label" for="sgTitle">Request Title <span class="required-star">*</span></label>
    <input type="text" id="sgTitle" name="title" maxlength="200" required
           class="form-input <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
           placeholder="e.g. Add bKash payment option to checkout"
           value="<?= $fieldValue('title') ?>">
    <?php $fieldError('title'); ?>
</div>

<div class="form-group">
    <label class="form-label" for="sgDescription">Additional work required <span class="required-star">*</span></label>
    <textarea id="sgDescription" name="description" rows="6" required minlength="10" maxlength="10000"
              class="form-textarea <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
              placeholder="Describe the new features or changes, who will use them, and any details the freelancer needs to estimate the work."><?= $fieldValue('description') ?></textarea>
    <?php $fieldError('description'); ?>
</div>

<div class="form-group">
    <label class="form-label" for="sgReason">Why is this change needed? <span class="required-star">*</span></label>
    <textarea id="sgReason" name="reason" rows="3" required minlength="5" maxlength="5000"
              class="form-textarea <?= isset($errors['reason']) ? 'is-invalid' : '' ?>"
              placeholder="e.g. Most of our customers pay with mobile wallets, so card-only checkout is losing sales."><?= $fieldValue('reason') ?></textarea>
    <?php $fieldError('reason'); ?>
</div>
