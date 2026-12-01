<?php
// app/views/scope_guard/view.php — change-request detail, estimate, client decision and history
//
// Provided by ScopeGuardController::view():
//   $request, $history, $isClient, $canEstimate, $canDecide, $canEdit

$requestId = (int)$request['id'];
$status    = $request['status'];
$pageTitle = $request['title'] . ' — ScopeGuard';
$csrf      = Auth::csrfToken();

$hasEstimate = $status !== 'pending';
$cost        = (float)$request['estimated_cost'];
$days        = (int)$request['estimated_days'];
$budget      = (float)$request['project_budget'];
$deadline    = $request['project_deadline'];
$projected   = ScopeRequest::projectedChanges($budget, $deadline, $cost, $days);

$formatDate = fn(?string $date): string => $date ? date('M j, Y', strtotime($date)) : 'Not set';

$historyLabels = [
    'submitted' => ['Request submitted', 'bi-send'],
    'edited'    => ['Request edited', 'bi-pencil'],
    'estimated' => ['Estimate provided', 'bi-calculator'],
    'approved'  => ['Estimate approved — project updated', 'bi-check2-circle'],
    'rejected'  => ['Estimate rejected', 'bi-x-circle'],
];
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
            <?php require __DIR__ . '/_flash.php'; ?>

            <div style="display:flex; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="<?= Auth::base('scope-guard') ?>" class="btn-secondary sg-back">
                    <i class="bi bi-arrow-left"></i> All Requests
                </a>
                <a href="<?= Auth::base('projects/view?id=' . (int)$request['project_id']) ?>" class="btn-secondary sg-back">
                    <i class="bi bi-folder2-open"></i> Project
                </a>
            </div>

            <!-- Hero -->
            <div class="client-hero-card">
                <div class="client-hero-info">
                    <div class="client-hero-avatar sg-hero-avatar"><i class="bi bi-shield-check"></i></div>
                    <div class="client-hero-meta">
                        <div class="sg-muted" style="margin-bottom:0.25rem;">
                            <?= htmlspecialchars($request['project_title']) ?> · Client: <?= htmlspecialchars($request['client_name']) ?>
                        </div>
                        <h1><?= htmlspecialchars($request['title']) ?></h1>
                        <div class="client-hero-tags">
                            <span class="sg-badge sg-badge-<?= htmlspecialchars($status) ?>">
                                <?= ScopeRequest::STATUSES[$status] ?? htmlspecialchars($status) ?>
                            </span>
                            <span class="sg-muted">
                                Request #<?= $requestId ?> · Submitted by <?= htmlspecialchars($request['requester_name']) ?>
                                on <?= $formatDate($request['created_at']) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <?php if ($canEdit): ?>
                <div class="module-actions">
                    <a href="<?= Auth::base('scope-guard/edit?id=' . $requestId) ?>" class="btn-secondary">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                    <form method="POST" action="<?= Auth::base('scope-guard/delete') ?>" style="margin:0;"
                          onsubmit="return confirm('Withdraw this change request?');">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="id" value="<?= $requestId ?>">
                        <button type="submit" class="btn-secondary sg-btn-danger">
                            <i class="bi bi-trash3"></i> Withdraw
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <div class="sg-detail-grid">
                <!-- Left column -->
                <div class="sg-column">
                    <!-- 1. The request -->
                    <div class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-chat-left-text"></i> Requested Changes</h3></div>
                        <div class="profile-card-body">
                            <div class="sg-prose"><?= htmlspecialchars($request['description']) ?></div>
                        </div>
                    </div>

                    <!-- 2–3. Estimate -->
                    <div class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-calculator"></i> Freelancer Estimate</h3></div>
                        <div class="profile-card-body">
                            <?php if ($hasEstimate): ?>
                                <div class="sg-estimate-grid">
                                    <div class="sg-estimate-box">
                                        <span class="sg-estimate-label">Additional cost</span>
                                        <span class="sg-estimate-value">+<?= ScopeRequest::formatMoney($cost) ?></span>
                                    </div>
                                    <div class="sg-estimate-box">
                                        <span class="sg-estimate-label">Additional time</span>
                                        <span class="sg-estimate-value">+<?= $days ?> day<?= $days === 1 ? '' : 's' ?></span>
                                    </div>
                                </div>
                                <?php if (!empty($request['explanation'])): ?>
                                    <div class="sg-prose" style="margin-top:1rem;"><?= htmlspecialchars($request['explanation']) ?></div>
                                <?php endif; ?>
                            <?php elseif (!$canEstimate): ?>
                                <p class="sg-placeholder">
                                    <?= htmlspecialchars($request['freelancer_name']) ?> is reviewing this request and will send the extra cost and time.
                                </p>
                            <?php endif; ?>

                            <?php if ($canEstimate): ?>
                                <form method="POST" action="<?= Auth::base('scope-guard/estimate') ?>" class="sg-estimate-form <?= $hasEstimate ? 'sg-revise' : '' ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= $requestId ?>">
                                    <?php if ($hasEstimate): ?>
                                        <div class="form-section-title"><i class="bi bi-arrow-repeat"></i> Revise estimate</div>
                                    <?php endif; ?>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label class="form-label" for="sgCost">Additional cost (<?= ScopeRequest::CURRENCY ?>) <span class="required-star">*</span></label>
                                            <input type="number" id="sgCost" name="estimated_cost" class="form-input" min="0" step="0.01" required
                                                   value="<?= $hasEstimate ? htmlspecialchars(number_format($cost, 2, '.', '')) : '' ?>" placeholder="10000">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="sgDays">Additional time (days) <span class="required-star">*</span></label>
                                            <input type="number" id="sgDays" name="estimated_days" class="form-input" min="0" max="3650" step="1" required
                                                   value="<?= $hasEstimate ? $days : '' ?>" placeholder="7">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="sgExplanation">Explanation for the client</label>
                                        <textarea id="sgExplanation" name="explanation" class="form-textarea" rows="4"
                                                  placeholder="What the extra work involves and why it costs this much."><?= htmlspecialchars($request['explanation'] ?? '') ?></textarea>
                                    </div>
                                    <div class="form-footer" style="margin-top:0;">
                                        <button type="submit" class="btn-action-primary">
                                            <i class="bi bi-send"></i>
                                            <span><?= $hasEstimate ? 'Send Revised Estimate' : 'Send Estimate to Client' ?></span>
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 4. Client decision -->
                    <?php if ($canDecide): ?>
                        <div class="profile-card sg-decision-card">
                            <div class="profile-card-header"><h3><i class="bi bi-hand-thumbs-up"></i> Your Decision</h3></div>
                            <div class="profile-card-body">
                                <p style="margin-top:0;">If you approve, the project will be updated as follows:</p>
                                <table class="sg-impact-table">
                                    <tr>
                                        <th>Budget</th>
                                        <td><?= ScopeRequest::formatMoney($budget) ?></td>
                                        <td><i class="bi bi-arrow-right"></i></td>
                                        <td><strong><?= ScopeRequest::formatMoney($projected['budget']) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th>Deadline</th>
                                        <td><?= $formatDate($deadline) ?></td>
                                        <td><i class="bi bi-arrow-right"></i></td>
                                        <td><strong><?= $formatDate($projected['deadline']) ?></strong></td>
                                    </tr>
                                </table>
                                <p class="sg-muted">Rejecting leaves the project budget and deadline unchanged.</p>

                                <form method="POST" class="sg-decision-form">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= $requestId ?>">
                                    <div class="form-group">
                                        <label class="form-label" for="sgComment">Comment (optional)</label>
                                        <textarea id="sgComment" name="comment" class="form-textarea" rows="2" maxlength="2000"
                                                  placeholder="Anything the freelancer should know about your decision."></textarea>
                                    </div>
                                    <div class="form-footer" style="margin-top:0;">
                                        <button type="submit" formaction="<?= Auth::base('scope-guard/reject') ?>" class="btn-secondary sg-btn-danger"
                                                onclick="return confirm('Reject this estimate? The project will not change.');">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </button>
                                        <button type="submit" formaction="<?= Auth::base('scope-guard/approve') ?>" class="btn-action-primary sg-btn-approve"
                                                onclick="return confirm('Approve this estimate? The project budget and deadline will be updated.');">
                                            <i class="bi bi-check-lg"></i> <span>Approve &amp; Update Project</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php elseif (!$isClient && $status === 'estimated'): ?>
                        <div class="sg-notice">
                            <i class="bi bi-info-circle"></i>
                            Waiting for <?= htmlspecialchars($request['client_name']) ?> to approve or reject. Only the client can make this decision.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right column -->
                <div class="sg-column">
                    <div class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-folder2-open"></i> Project</h3></div>
                        <div class="profile-card-body">
                            <div class="sg-info-row"><span>Project</span>
                                <a href="<?= Auth::base('projects/view?id=' . (int)$request['project_id']) ?>"><?= htmlspecialchars($request['project_title']) ?></a>
                            </div>
                            <div class="sg-info-row"><span>Freelancer</span><strong><?= htmlspecialchars($request['freelancer_name']) ?></strong></div>
                            <div class="sg-info-row"><span>Current budget</span><strong><?= ScopeRequest::formatMoney($budget) ?></strong></div>
                            <div class="sg-info-row"><span>Current deadline</span><strong><?= $formatDate($deadline) ?></strong></div>
                        </div>
                    </div>

                    <!-- 5. History -->
                    <div class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-clock-history"></i> Decision History</h3></div>
                        <div class="profile-card-body">
                            <?php if (!$history): ?>
                                <p class="sg-placeholder">No activity recorded yet.</p>
                            <?php else: ?>
                                <ol class="sg-history">
                                    <?php foreach ($history as $h): ?>
                                        <?php [$label, $icon] = $historyLabels[$h['action']] ?? [ucfirst($h['action']), 'bi-dot']; ?>
                                        <li class="sg-history-item sg-history-<?= htmlspecialchars($h['action']) ?>">
                                            <span class="sg-history-dot"><i class="bi <?= $icon ?>"></i></span>
                                            <div>
                                                <div class="sg-history-title"><?= $label ?></div>
                                                <div class="sg-muted">
                                                    <?= htmlspecialchars($h['user_name']) ?> · <?= date('M j, Y g:i a', strtotime($h['created_at'])) ?>
                                                </div>
                                                <?php if (!empty($h['comment'])): ?>
                                                    <div class="sg-history-comment"><?= htmlspecialchars($h['comment']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
