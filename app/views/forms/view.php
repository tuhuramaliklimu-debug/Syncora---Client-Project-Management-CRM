<?php
// app/views/forms/view.php — One form.
// Provided by FormController::render(): $form (with 'fields'), $isClient, $submissions, $errors, $old
$e      = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$csrf   = $e(Auth::csrfToken());
$id     = (int)$form['id'];
$status = $form['status'];
$canFill = $isClient && !$form['submitted'];

/** One field as an input. $disabled for the freelancer's preview. */
$field = function (array $f, mixed $value, bool $disabled) use ($e, $errors): string {
    $name = 'answers[' . $e($f['key']) . ']';
    $id   = 'fm_' . $e($f['key']);
    $dis  = $disabled ? ' disabled' : '';
    $req  = $f['required'] && !$disabled ? ' required' : '';
    $bad  = isset($errors[$f['key']]) ? ' is-invalid' : '';
    switch ($f['type']) {
        case 'textarea':
            return "<textarea id=\"$id\" name=\"$name\" class=\"form-textarea$bad\" rows=\"4\" maxlength=\"5000\"$req$dis>" . $e($value) . '</textarea>';
        case 'dropdown':
            $html = "<select id=\"$id\" name=\"$name\" class=\"form-select$bad\"$req$dis><option value=\"\">Choose…</option>";
            foreach ($f['options'] as $o) {
                $html .= '<option value="' . $e($o) . '"' . ($value === $o ? ' selected' : '') . '>' . $e($o) . '</option>';
            }
            return $html . '</select>';
        case 'checkbox':
            if (!$f['options']) {
                return "<label class=\"fm-check\"><input type=\"checkbox\" id=\"$id\" name=\"$name\" value=\"1\"" . ($value ? ' checked' : '') . "$dis> Yes</label>";
            }
            $html = '<div class="fm-checks">';
            foreach ($f['options'] as $o) {
                $checked = is_array($value) && in_array($o, $value, true) ? ' checked' : '';
                $html .= "<label class=\"fm-check\"><input type=\"checkbox\" name=\"{$name}[]\" value=\"" . $e($o) . "\"$checked$dis> " . $e($o) . '</label>';
            }
            return $html . '</div>';
        default: // text, email, number
            $type = ['email' => 'email', 'number' => 'number'][$f['type']] ?? 'text';
            $max  = $f['type'] === 'text' ? ' maxlength="500"' : '';
            $step = $f['type'] === 'number' ? ' step="any"' : '';
            return "<input type=\"$type\" id=\"$id\" name=\"$name\" class=\"form-input$bad\" value=\"" . $e(is_array($value) ? '' : $value) . "\"$max$step$req$dis>";
    }
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $pageTitle = $form['title']; require __DIR__ . '/_head.php'; ?>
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
                    <a href="<?= Auth::base('forms') ?>" class="fm-back"><i class="bi bi-arrow-left"></i> All forms</a>
                    <h1><?= $e($form['title']) ?></h1>
                    <p>
                        <?php if ($isClient): ?>
                            From <?= $e($form['owner_name']) ?>
                        <?php else: ?>
                            <span class="fm-badge fm-badge-<?= $e($status) ?>"><?= FormTemplate::STATUSES[$status] ?></span>
                            Created <?= date('M j, Y', strtotime($form['created_at'])) ?> · <?= count($form['fields']) ?> fields · <?= count($submissions) ?> responses
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (!$isClient): ?>
                    <div class="fm-actions">
                        <?php foreach (['published' => ['Publish', 'bi-send', 'btn-action-primary'], 'draft' => ['Back to Draft', 'bi-pencil', 'btn-secondary'], 'archived' => ['Archive', 'bi-archive', 'btn-secondary']] as $to => [$label, $icon, $cls]):
                            if ($to === $status) continue; ?>
                            <form method="POST" action="<?= Auth::base('forms/status') ?>" data-async
                                  <?= $to === 'published' ? 'data-confirm="Publish this form? All your linked clients will be able to see and answer it." data-confirm-label="Publish"' : '' ?>>
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <input type="hidden" name="status" value="<?= $to ?>">
                                <button type="submit" class="<?= $cls ?>"><i class="bi <?= $icon ?>"></i> <span><?= $label ?></span></button>
                            </form>
                        <?php endforeach; ?>
                        <form method="POST" action="<?= Auth::base('forms/delete') ?>" data-async
                              data-confirm="Delete this form and all <?= count($submissions) ?> responses? This cannot be undone." data-confirm-label="Delete" data-confirm-tone="danger">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="btn-secondary fm-delete"><i class="bi bi-trash"></i> <span>Delete</span></button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$isClient && $status === 'draft'): ?>
                <div class="fm-note"><i class="bi bi-eye"></i> This is a draft. Check the questions below, then <strong>Publish</strong> it so your clients can answer.</div>
            <?php elseif ($isClient && $form['submitted']): ?>
                <div class="fm-note fm-note-done"><i class="bi bi-check-circle"></i> You already sent your answers to <?= $e($form['owner_name']) ?>. Thank you!</div>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2><i class="bi bi-ui-checks" style="color:var(--color-primary); margin-right:6px;"></i> <?= $isClient ? 'Your answers' : 'Preview' ?></h2>
                    <?php if ($canFill): ?><span class="fm-muted">Fields marked <span class="required-star">*</span> are required</span><?php endif; ?>
                </div>
                <form method="POST" action="<?= Auth::base('forms/submit') ?>" class="form-card-body" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <?php if ($form['description']): ?>
                        <p class="fm-desc"><?= nl2br($e($form['description'])) ?></p>
                    <?php endif; ?>

                    <?php foreach ($form['fields'] as $f): ?>
                        <div class="form-group">
                            <label class="form-label" for="fm_<?= $e($f['key']) ?>">
                                <?= $e($f['label']) ?><?= $f['required'] ? ' <span class="required-star">*</span>' : '' ?>
                                <?php if (!$isClient): ?><span class="fm-type"><?= $e($f['type']) ?></span><?php endif; ?>
                            </label>
                            <?= $field($f, $old[$f['key']] ?? null, !$canFill) ?>
                            <?php if (isset($errors[$f['key']])): ?>
                                <div class="invalid-feedback" style="display:block;"><?= $e($errors[$f['key']]) ?></div>
                            <?php elseif ($f['help']): ?>
                                <span class="fm-help"><?= $e($f['help']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($canFill): ?>
                        <div class="form-footer">
                            <button type="submit" class="btn-action-primary"><i class="bi bi-send"></i> <span>Send Answers</span></button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$isClient): ?>
                <div class="table-card">
                    <div class="table-card-header">
                        <h2 class="table-card-title">
                            <i class="bi bi-inbox" style="color:var(--color-primary);"></i>
                            <span>Responses (<?= count($submissions) ?>)</span>
                        </h2>
                        <?php if ($submissions): ?>
                            <a href="<?= Auth::base('forms/export?id=' . $id) ?>" class="btn-secondary"><i class="bi bi-filetype-csv"></i> <span>Export CSV</span></a>
                        <?php endif; ?>
                    </div>
                    <?php if (!$submissions): ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <div class="empty-state-title">No responses yet</div>
                            <p class="empty-state-desc"><?= $status === 'published' ? 'Answers from your clients will appear here.' : 'Publish the form so your clients can answer it.' ?></p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Submitted</th>
                                        <?php foreach ($form['fields'] as $f): ?><th><?= $e($f['label']) ?></th><?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($submissions as $s): ?>
                                    <tr>
                                        <td><?= $e($s['client_name'] ?? '(deleted client)') ?></td>
                                        <td><?= date('M j, Y', strtotime($s['submitted_at'])) ?></td>
                                        <?php foreach ($form['fields'] as $f): ?>
                                            <td class="fm-answer"><?= nl2br($e(FormSchema::display($s['answers'][$f['key']] ?? null))) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
function toggleSidebar() { document.getElementById('appSidebar').classList.toggle('open'); }
</script>
</body>
</html>
