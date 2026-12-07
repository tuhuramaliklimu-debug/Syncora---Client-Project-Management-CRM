<?php
// app/views/scope_guard/view.php — change-request detail
//
// Sections: 1 request · 2 project & client · 3 attachment · 4 estimate ·
//           5 original vs proposed · 6 client decision · 7 activity timeline
//
// Provided by ScopeGuardController::view():
//   $request, $history, $isClient, $status, $canEstimate, $canDecide, $canEdit
// The AI draft panel (freelancer only) reads $request['ai_draft'] — see AiEstimator.

$requestId   = (int)$request['id'];
$pageTitle   = $request['title'] . ' — ScopeGuard';
$csrf        = Auth::csrfToken();
$hasEstimate = $status !== 'pending';
$isDecided   = in_array($status, ['approved', 'rejected'], true);
$cost        = (float)$request['estimated_cost'];
$days        = (int)$request['estimated_days'];
$aiReady     = $canEstimate && AiEstimator::isAvailable();
$aiDraft     = $canEstimate && !empty($request['ai_draft']) ? json_decode($request['ai_draft'], true) : null;

$formatDate     = fn(?string $d): string => $d ? date('M j, Y', strtotime($d)) : 'Not set';
$formatDateTime = fn(?string $d): string => $d ? date('M j, Y g:i a', strtotime($d)) : '—';
$formatBytes    = fn(int $b): string => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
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
                    <i class="bi bi-arrow-left"></i> All Requests
                </a>
                <a href="<?= Auth::base('projects/view?id=' . (int)$request['project_id']) ?>" class="btn-secondary sg-back">
                    <i class="bi bi-folder2-open"></i> Project
                </a>
            </div>

            <!-- Hero -->
            <section class="sg-hero sg-hero-detail">
                <div class="sg-hero-top">
                    <div class="sg-hero-copy">
                        <span class="sg-eyebrow">
                            <i class="bi bi-folder2-open"></i>
                            <?= htmlspecialchars($request['project_title']) ?> · Client: <?= htmlspecialchars($request['client_name']) ?>
                        </span>
                        <h1><?= htmlspecialchars($request['title']) ?></h1>
                        <div class="sg-hero-tags">
                            <span class="sg-badge sg-badge-<?= htmlspecialchars($status) ?>">
                                <?= ScopeRequest::STATUSES[$status] ?? htmlspecialchars($status) ?>
                            </span>
                            <span>Request #<?= $requestId ?> · Submitted <?= $formatDateTime($request['created_at']) ?></span>
                        </div>
                    </div>

                <div class="module-actions sg-hero-actions"<?= $canDecide || $canEdit ? '' : ' hidden' ?>>
                    <?php if ($canDecide): ?>
                        <a href="<?= Auth::base('scope-guard/review?id=' . $requestId) ?>" class="btn-action-primary">
                            <i class="bi bi-clipboard-check"></i> <span>Review Estimate</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                        <a href="<?= Auth::base('scope-guard/edit?id=' . $requestId) ?>" class="btn-secondary">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <form method="POST" action="<?= Auth::base('scope-guard/delete') ?>" style="margin:0;" data-async
                              data-confirm="Withdraw this change request? It will be deleted along with its attachment."
                              data-confirm-label="Withdraw" data-confirm-tone="danger">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="id" value="<?= $requestId ?>">
                            <button type="submit" class="btn-secondary sg-btn-danger">
                                <i class="bi bi-trash3"></i> Withdraw
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                </div>
                <?php require __DIR__ . '/_track.php'; ?>
            </section>

            <?php if ($canDecide): ?>
                <div class="sg-notice sg-notice-action">
                    <i class="bi bi-bell"></i>
                    <span><?= htmlspecialchars($request['freelancer_name']) ?> sent an estimate. Please review it and approve or reject.</span>
                    <a href="<?= Auth::base('scope-guard/review?id=' . $requestId) ?>" class="btn-action-primary sg-row-btn">Review Estimate</a>
                </div>
            <?php endif; ?>

            <div class="sg-detail-grid">
                <!-- Left column -->
                <div class="sg-column">
                    <!-- 1. Request information -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-chat-left-text"></i> Request Information</h3></div>
                        <div class="profile-card-body">
                            <h4 class="sg-subhead">Additional work required</h4>
                            <div class="sg-prose"><?= htmlspecialchars($request['description']) ?></div>

                            <h4 class="sg-subhead">Reason for the change</h4>
                            <?php if (!empty($request['reason'])): ?>
                                <div class="sg-prose"><?= htmlspecialchars($request['reason']) ?></div>
                            <?php else: ?>
                                <p class="sg-placeholder">No reason given.</p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- 4. Freelancer estimate -->
                    <section class="profile-card" id="estimate">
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
                                    <h4 class="sg-subhead">Explanation</h4>
                                    <div class="sg-prose"><?= htmlspecialchars($request['explanation']) ?></div>
                                <?php endif; ?>
                                <p class="sg-muted" style="margin-top:0.75rem;">
                                    By <?= htmlspecialchars($request['freelancer_name']) ?> · <?= $formatDateTime($request['estimated_at']) ?>
                                </p>
                            <?php elseif (!$canEstimate): ?>
                                <p class="sg-placeholder">
                                    <?= htmlspecialchars($request['freelancer_name']) ?>
                                    <?= $request['reviewed_at'] ? 'is reviewing this request' : 'has not opened this request yet' ?>
                                    and will send the extra cost and time.
                                </p>
                            <?php endif; ?>

                            <?php if ($canEstimate): ?>
                                <!-- AI estimate assistant: drafts only; nothing reaches the client until the form below is sent -->
                                <div class="sg-ai" id="ai-draft">
                                    <div class="sg-ai-head">
                                        <div>
                                            <div class="sg-ai-title"><i class="bi bi-stars"></i> AI estimate assistant</div>
                                            <p class="sg-muted sg-ai-intro">
                                                Reads the project's scope and this request, then drafts the extra hours, cost and time
                                                and says whether it is really new work. Only you see the draft; it can take up to a minute.
                                            </p>
                                        </div>
                                        <?php if ($aiReady): ?>
                                            <form method="POST" action="<?= Auth::base('scope-guard/ai-draft') ?>" data-async style="margin:0;">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <input type="hidden" name="id" value="<?= $requestId ?>">
                                                <button type="submit" class="btn-secondary sg-ai-btn">
                                                    <i class="bi bi-<?= $aiDraft ? 'arrow-repeat' : 'stars' ?>"></i>
                                                    <span><?= $aiDraft ? 'Regenerate' : 'Draft with AI' ?></span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="sg-ai-off" title="Run composer install and set GEMINI_API_KEY or ANTHROPIC_API_KEY in .env">
                                                <i class="bi bi-plug"></i> AI not set up
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($aiDraft): ?>
                                        <?php $verdict = isset(AiEstimator::VERDICTS[$aiDraft['verdict'] ?? '']) ? $aiDraft['verdict'] : 'unclear'; ?>
                                        <div class="sg-ai-verdict sg-ai-verdict-<?= $verdict ?>">
                                            <strong><i class="bi bi-<?= ['out_of_scope' => 'exclamation-diamond', 'in_scope' => 'check2-circle', 'unclear' => 'question-circle'][$verdict] ?>"></i>
                                                <?= AiEstimator::VERDICTS[$verdict] ?></strong>
                                            <?php if (($aiDraft['verdict_reason'] ?? '') !== ''): ?>
                                                <p><?= htmlspecialchars($aiDraft['verdict_reason']) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="sg-estimate-grid sg-ai-grid">
                                            <div class="sg-estimate-box">
                                                <span class="sg-estimate-label">Extra effort</span>
                                                <span class="sg-estimate-value"><?= rtrim(rtrim(number_format((float)$aiDraft['estimated_hours'], 1), '0'), '.') ?> h</span>
                                            </div>
                                            <div class="sg-estimate-box">
                                                <span class="sg-estimate-label">Additional cost</span>
                                                <span class="sg-estimate-value">+<?= ScopeRequest::formatMoney((float)$aiDraft['estimated_cost']) ?></span>
                                            </div>
                                            <div class="sg-estimate-box">
                                                <span class="sg-estimate-label">Additional time</span>
                                                <span class="sg-estimate-value">+<?= (int)$aiDraft['estimated_days'] ?> day<?= (int)$aiDraft['estimated_days'] === 1 ? '' : 's' ?></span>
                                            </div>
                                        </div>

                                        <?php foreach (['assumptions' => 'Assumptions', 'risks' => 'Risks', 'questions_for_client' => 'Questions to ask the client'] as $key => $label): ?>
                                            <?php if (!empty($aiDraft[$key])): ?>
                                                <h4 class="sg-subhead"><?= $label ?></h4>
                                                <ul class="sg-ai-list">
                                                    <?php foreach ($aiDraft[$key] as $item): ?>
                                                        <li><?= htmlspecialchars($item) ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        <?php endforeach; ?>

                                        <?php if (($aiDraft['client_explanation'] ?? '') !== ''): ?>
                                            <h4 class="sg-subhead">Draft explanation for the client</h4>
                                            <div class="sg-prose sg-ai-explanation"><?= htmlspecialchars($aiDraft['client_explanation']) ?></div>
                                        <?php endif; ?>

                                        <div class="sg-ai-foot">
                                            <span class="sg-muted">AI draft · <?= $formatDateTime($request['ai_drafted_at']) ?> · check it before sending</span>
                                            <button type="button" class="btn-action-primary sg-ai-use"
                                                    data-cost="<?= htmlspecialchars(number_format((float)$aiDraft['estimated_cost'], 2, '.', '')) ?>"
                                                    data-days="<?= (int)$aiDraft['estimated_days'] ?>"
                                                    data-explanation="<?= htmlspecialchars($aiDraft['client_explanation'] ?? '') ?>">
                                                <i class="bi bi-box-arrow-in-down"></i> <span>Use this draft</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form method="POST" action="<?= Auth::base('scope-guard/estimate') ?>" data-async
                                      class="sg-estimate-form <?= $hasEstimate ? 'sg-revise' : '' ?>"
                                      data-confirm="<?= $hasEstimate ? 'Send the revised estimate to the client?' : 'Send this estimate to the client? They will be notified to approve or reject it.' ?>"
                                      data-confirm-label="Send Estimate">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= $requestId ?>">
                                    <?php if ($hasEstimate): ?>
                                        <div class="form-section-title"><i class="bi bi-arrow-repeat"></i> Revise estimate (until the client decides)</div>
                                    <?php endif; ?>
                                    <div class="form-error-box" role="alert" hidden></div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label class="form-label" for="sgCost">Additional cost (<?= htmlspecialchars(Money::symbol()) ?>) <span class="required-star">*</span></label>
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
                                        <label class="form-label" for="sgExplanation">Explanation for the client <span class="required-star">*</span></label>
                                        <textarea id="sgExplanation" name="explanation" class="form-textarea" rows="4" required minlength="10" maxlength="5000"
                                                  placeholder="What the extra work involves and how you arrived at this cost and time."><?= htmlspecialchars($request['explanation'] ?? '') ?></textarea>
                                    </div>
                                    <p class="sg-muted sg-live-preview"
                                       data-budget="<?= htmlspecialchars((string)(float)$request['project_budget']) ?>"
                                       data-deadline="<?= htmlspecialchars((string)$request['project_deadline']) ?>"
                                       data-currency="<?= htmlspecialchars(Money::symbol()) ?>"></p>
                                    <div class="form-footer" style="margin-top:0;">
                                        <button type="submit" class="btn-action-primary">
                                            <i class="bi bi-send"></i>
                                            <span><?= $hasEstimate ? 'Send Revised Estimate' : 'Send Estimate to Client' ?></span>
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- 5. Original vs proposed -->
                    <?php if ($hasEstimate): ?>
                        <section class="profile-card">
                            <div class="profile-card-header"><h3><i class="bi bi-arrow-left-right"></i> Original vs Proposed</h3></div>
                            <div class="profile-card-body">
                                <?php require __DIR__ . '/_comparison.php'; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- 6. Client decision -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-hand-thumbs-up"></i> Client Decision</h3></div>
                        <div class="profile-card-body">
                            <?php if ($isDecided): ?>
                                <div class="sg-decision sg-decision-<?= htmlspecialchars($status) ?>">
                                    <i class="bi <?= $status === 'approved' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i>
                                    <div>
                                        <strong><?= $status === 'approved' ? 'Approved' : 'Rejected' ?></strong>
                                        by <?= htmlspecialchars($request['decided_by_name'] ?? 'client') ?>
                                        on <?= $formatDateTime($request['decided_at']) ?>
                                        <?php if (!empty($request['decision_comment'])): ?>
                                            <div class="sg-prose" style="margin-top:0.4rem;"><?= htmlspecialchars($request['decision_comment']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php elseif ($canDecide): ?>
                                <p style="margin:0 0 0.75rem;">The estimate is waiting for your decision.</p>
                                <a href="<?= Auth::base('scope-guard/review?id=' . $requestId) ?>" class="btn-action-primary">
                                    <i class="bi bi-clipboard-check"></i> <span>Review &amp; Decide</span>
                                </a>
                            <?php elseif ($status === 'estimated'): ?>
                                <p class="sg-placeholder">Waiting for <?= htmlspecialchars($request['client_name']) ?> to approve or reject. Only the client can make this decision.</p>
                            <?php else: ?>
                                <p class="sg-placeholder">The client decides once an estimate has been sent.</p>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>

                <!-- Right column -->
                <div class="sg-column">
                    <!-- 2. Project & client -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-folder2-open"></i> Project &amp; Client</h3></div>
                        <div class="profile-card-body">
                            <div class="sg-info-row"><span>Project</span>
                                <a href="<?= Auth::base('projects/view?id=' . (int)$request['project_id']) ?>"><?= htmlspecialchars($request['project_title']) ?></a>
                            </div>
                            <div class="sg-info-row"><span>Client</span>
                                <strong><?= htmlspecialchars($request['client_name']) ?><?= !empty($request['client_company']) ? ' (' . htmlspecialchars($request['client_company']) . ')' : '' ?></strong>
                            </div>
                            <div class="sg-info-row"><span>Requested by</span><strong><?= htmlspecialchars($request['requester_name']) ?></strong></div>
                            <div class="sg-info-row"><span>Freelancer</span><strong><?= htmlspecialchars($request['freelancer_name']) ?></strong></div>
                            <div class="sg-info-row"><span>Current budget</span><strong><?= ScopeRequest::formatMoney((float)$request['project_budget']) ?></strong></div>
                            <div class="sg-info-row"><span>Current deadline</span><strong><?= $formatDate($request['project_deadline']) ?></strong></div>
                        </div>
                    </section>

                    <!-- 3. Attachment -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-paperclip"></i> Attached Files</h3></div>
                        <div class="profile-card-body">
                            <?php if (!empty($request['attachment_path'])): ?>
                                <a class="sg-file" href="<?= Auth::base('scope-guard/attachment?id=' . $requestId) ?>">
                                    <i class="bi bi-file-earmark-arrow-down"></i>
                                    <span>
                                        <strong><?= htmlspecialchars($request['attachment_name']) ?></strong>
                                        <span class="sg-muted"><?= $formatBytes((int)$request['attachment_size']) ?> · Download</span>
                                    </span>
                                </a>
                            <?php else: ?>
                                <p class="sg-placeholder">No files attached.</p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- Key dates -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-calendar-event"></i> Key Dates</h3></div>
                        <div class="profile-card-body">
                            <div class="sg-info-row"><span>Submitted</span><strong><?= $formatDateTime($request['created_at']) ?></strong></div>
                            <div class="sg-info-row"><span>Reviewed</span><strong><?= $formatDateTime($request['reviewed_at']) ?></strong></div>
                            <div class="sg-info-row"><span>Estimated</span><strong><?= $formatDateTime($request['estimated_at']) ?></strong></div>
                            <div class="sg-info-row"><span>Decided</span><strong><?= $formatDateTime($request['decided_at']) ?></strong></div>
                        </div>
                    </section>

                    <!-- 7. Activity timeline (read-only) -->
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-clock-history"></i> Activity Timeline</h3></div>
                        <div class="profile-card-body">
                            <?php if (!$history): ?>
                                <p class="sg-placeholder">No activity recorded yet.</p>
                            <?php else: ?>
                                <ol class="sg-history">
                                    <?php foreach ($history as $h): ?>
                                        <?php [$label, $icon] = ScopeRequest::HISTORY_ACTIONS[$h['action']] ?? [ucfirst(str_replace('_', ' ', $h['action'])), 'bi-dot']; ?>
                                        <li class="sg-history-item sg-history-<?= htmlspecialchars($h['action']) ?>">
                                            <span class="sg-history-dot"><i class="bi <?= $icon ?>"></i></span>
                                            <div>
                                                <div class="sg-history-title"><?= htmlspecialchars($label) ?></div>
                                                <div class="sg-muted">
                                                    <?= htmlspecialchars($h['user_name']) ?> (<?= htmlspecialchars($h['user_role']) ?>) · <?= $formatDateTime($h['created_at']) ?>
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
                    </section>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
