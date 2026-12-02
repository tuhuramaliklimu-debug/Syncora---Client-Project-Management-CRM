<?php
// app/views/scope_guard/review.php — client reviews the estimate and approves or rejects it
//
// Provided by ScopeGuardController::review(): $request (status 'estimated', owned by this client)

$requestId = (int)$request['id'];
$pageTitle = 'Review Estimate — ' . $request['title'];
$cost      = (float)$request['estimated_cost'];
$days      = (int)$request['estimated_days'];

$formatDateTime = fn(?string $d): string => $d ? date('M j, Y g:i a', strtotime($d)) : '—';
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
                    <i class="bi bi-arrow-left"></i> Request Details
                </a>
            </div>

            <section class="sg-hero sg-hero-detail">
                <div class="sg-hero-top">
                    <div class="sg-hero-copy">
                        <span class="sg-eyebrow"><i class="bi bi-clipboard-check"></i> Your decision is needed</span>
                        <h1>Review Estimate</h1>
                        <p>
                            <strong><?= htmlspecialchars($request['title']) ?></strong> on
                            <?= htmlspecialchars($request['project_title']) ?>.
                            <?= htmlspecialchars($request['freelancer_name']) ?> has estimated the extra cost and time below.
                        </p>
                    </div>
                    <div class="sg-impact">
                        <span class="sg-impact-label">If you approve</span>
                        <strong class="sg-impact-value">+<?= ScopeRequest::formatMoney($cost) ?></strong>
                        <span class="sg-impact-sub"><i class="bi bi-calendar-plus"></i> +<?= $days ?> day<?= $days === 1 ? '' : 's' ?> on the deadline</span>
                    </div>
                </div>
                <?php require __DIR__ . '/_track.php'; ?>
            </section>

            <div class="sg-review-grid">
                <div class="sg-column">
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-calculator"></i> Estimate</h3></div>
                        <div class="profile-card-body">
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

                            <h4 class="sg-subhead">Original vs proposed</h4>
                            <?php require __DIR__ . '/_comparison.php'; ?>

                            <h4 class="sg-subhead">Freelancer's explanation</h4>
                            <div class="sg-prose"><?= htmlspecialchars($request['explanation'] ?? '') ?></div>
                        </div>
                    </section>

                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-chat-left-text"></i> Your Request</h3></div>
                        <div class="profile-card-body">
                            <div class="sg-prose"><?= htmlspecialchars($request['description']) ?></div>
                            <?php if (!empty($request['reason'])): ?>
                                <h4 class="sg-subhead">Reason</h4>
                                <div class="sg-prose"><?= htmlspecialchars($request['reason']) ?></div>
                            <?php endif; ?>
                            <div class="sg-dates">
                                <span><i class="bi bi-send"></i> Submitted <?= $formatDateTime($request['created_at']) ?></span>
                                <span><i class="bi bi-calculator"></i> Estimated <?= $formatDateTime($request['estimated_at']) ?></span>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="profile-card sg-decision-card">
                    <div class="profile-card-header"><h3><i class="bi bi-hand-thumbs-up"></i> Your Decision</h3></div>
                    <div class="profile-card-body">
                        <ul class="sg-decision-points">
                            <li><i class="bi bi-check-circle"></i> <strong>Approve:</strong> the project budget increases by <?= ScopeRequest::formatMoney($cost) ?> and the deadline moves by <?= $days ?> day<?= $days === 1 ? '' : 's' ?>.</li>
                            <li><i class="bi bi-x-circle"></i> <strong>Reject:</strong> the project stays exactly as it is.</li>
                        </ul>

                        <form method="POST" action="<?= Auth::base('scope-guard/decide') ?>" data-async>
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="id" value="<?= $requestId ?>">
                            <div class="form-error-box" role="alert" hidden></div>
                            <div class="form-group">
                                <label class="form-label" for="sgComment">Comment for the freelancer <span class="sg-optional">(optional)</span></label>
                                <textarea id="sgComment" name="comment" class="form-textarea" rows="3" maxlength="2000"
                                          placeholder="Anything the freelancer should know about your decision."></textarea>
                            </div>
                            <div class="sg-decision-buttons">
                                <button type="submit" name="decision" value="approve" class="btn-action-primary sg-btn-approve"
                                        data-confirm="Approve this estimate? The project budget will become <?= htmlspecialchars(ScopeRequest::formatMoney(ScopeRequest::projectedChanges((float)$request['project_budget'], $request['project_deadline'], $cost, $days)['budget'])) ?> and the deadline will be extended by <?= $days ?> day<?= $days === 1 ? '' : 's' ?>. This cannot be undone."
                                        data-confirm-label="Approve Estimate">
                                    <i class="bi bi-check-lg"></i> <span>Approve Estimate</span>
                                </button>
                                <button type="submit" name="decision" value="reject" class="btn-secondary sg-btn-danger"
                                        data-confirm="Reject this estimate? The project budget and deadline will not change. This cannot be undone."
                                        data-confirm-label="Reject Estimate" data-confirm-tone="danger">
                                    <i class="bi bi-x-lg"></i> Reject Estimate
                                </button>
                            </div>
                        </form>
                    </div>
                </aside>
            </div>
        </main>
    </div>
</div>

</body>
</html>
