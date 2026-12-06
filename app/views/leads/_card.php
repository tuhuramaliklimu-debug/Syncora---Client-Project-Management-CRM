<?php
// app/views/leads/_card.php — Reusable lead card partial for Pipeline Kanban Board
// Variables expected: $lead (array)

$leadId    = (int)$lead['id'];
$leadName  = htmlspecialchars($lead['name']);
$company   = htmlspecialchars($lead['company'] ?? '');
$email     = htmlspecialchars($lead['email']);
$phone     = htmlspecialchars($lead['phone'] ?? '');
$source    = htmlspecialchars($lead['source'] ?? 'Direct');
$value     = (float)($lead['estimated_value'] ?? 0);
$status    = $lead['status'] ?? 'new';
$isWon     = $status === 'converted';
?>
<div class="lead-card" id="leadCard-<?= $leadId ?>" data-id="<?= $leadId ?>" data-status="<?= $status ?>" draggable="true">
    <div class="lead-card-header">
        <div>
            <a href="<?= Auth::base('leads/view?id=' . $leadId) ?>" class="lead-card-title">
                <?= $leadName ?>
            </a>
            <?php if (!empty($company)): ?>
                <div class="lead-card-company">
                    <i class="bi bi-building"></i> <?= $company ?>
                </div>
            <?php endif; ?>
        </div>
        <span class="value-chip <?= $isWon ? 'value-chip-won' : '' ?>">
            <?= Money::format((float)$value) ?>
        </span>
    </div>

    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
        <span class="source-pill" title="Lead Source">
            <i class="bi bi-funnel"></i> <?= $source ?>
        </span>

        <!-- Quick Stage Selector -->
        <form method="POST" action="<?= Auth::base('leads/status') ?>" class="quick-stage-form" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $leadId ?>">
            <input type="hidden" name="redirect" value="leads?view=board">
            <select name="status" class="quick-stage-select" onchange="this.form.submit()" title="Change sales stage">
                <?php foreach (Lead::STAGES as $stKey => $stLabel): ?>
                    <option value="<?= $stKey ?>" <?= $status === $stKey ? 'selected' : '' ?>>
                        <?= $stLabel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="lead-card-meta">
        <div class="lead-card-contact">
            <?php if (!empty($email)): ?>
                <a href="mailto:<?= $email ?>" title="Send Email: <?= $email ?>"><i class="bi bi-envelope"></i></a>
            <?php endif; ?>
            <?php if (!empty($phone)): ?>
                <a href="tel:<?= $phone ?>" title="Call: <?= $phone ?>"><i class="bi bi-telephone"></i></a>
            <?php endif; ?>
            <span style="color:#94A3B8; font-size:0.72rem;">#<?= $leadId ?></span>
        </div>

        <div class="lead-card-actions">
            <?php if ($status !== 'converted'): ?>
                <a href="<?= Auth::base('leads/view?id=' . $leadId . '#convert') ?>" class="btn-icon-sm" title="Convert to Client" style="width:26px; height:26px; font-size:0.75rem; color:#059669;">
                    <i class="bi bi-person-check-fill"></i>
                </a>
            <?php else: ?>
                <span title="Converted to Client" style="color:#059669; font-size:0.8rem;"><i class="bi bi-check-circle-fill"></i></span>
            <?php endif; ?>
            <a href="<?= Auth::base('leads/edit?id=' . $leadId) ?>" class="btn-icon-sm" title="Edit Lead" style="width:26px; height:26px; font-size:0.75rem;">
                <i class="bi bi-pencil"></i>
            </a>
        </div>
    </div>
</div>
