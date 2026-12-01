<?php
// app/views/scope_guard/_form.php — title + description fields shared by create and edit.
// Expects $old (array) and $errors (array).

$fieldValue = fn(string $key): string => htmlspecialchars((string)($old[$key] ?? ''));
?>
<div class="form-group">
    <label class="form-label" for="sgTitle">Request Title <span class="required-star">*</span></label>
    <input type="text" id="sgTitle" name="title" maxlength="200" required autofocus
           class="form-input <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
           placeholder="e.g. Add bKash payment option to checkout"
           value="<?= $fieldValue('title') ?>">
    <?php if (isset($errors['title'])): ?>
        <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
    <?php endif; ?>
</div>

<div class="form-group">
    <label class="form-label" for="sgDescription">What do you need? <span class="required-star">*</span></label>
    <textarea id="sgDescription" name="description" rows="7" required
              class="form-textarea <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
              placeholder="Describe the additional features, who will use them, and anything the freelancer should know to estimate the work."><?= $fieldValue('description') ?></textarea>
    <?php if (isset($errors['description'])): ?>
        <div class="invalid-feedback"><?= htmlspecialchars($errors['description']) ?></div>
    <?php endif; ?>
</div>
