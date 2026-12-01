<?php
// app/views/scope_guard/_comparison.php — original vs proposed project budget and deadline.
// Expects $request (from ScopeRequest::findById) with an estimate (status != pending).

$cmpStatus = $request['status'];
$cmpCost   = (float)$request['estimated_cost'];
$cmpDays   = (int)$request['estimated_days'];

if ($cmpStatus === 'approved' && $request['budget_before'] !== null) {
    // Show the snapshot taken at approval, not today's (possibly since-changed) project values.
    $cmpOriginal = ['budget' => (float)$request['budget_before'], 'deadline' => $request['deadline_before']];
    $cmpProposed = ['budget' => (float)$request['budget_after'],  'deadline' => $request['deadline_after']];
} else {
    $cmpOriginal = ['budget' => (float)$request['project_budget'], 'deadline' => $request['project_deadline']];
    $cmpProposed = ScopeRequest::projectedChanges($cmpOriginal['budget'], $cmpOriginal['deadline'], $cmpCost, $cmpDays);
}

$cmpDate = fn(?string $d): string => $d ? date('M j, Y', strtotime($d)) : 'Not set';

$cmpCaption = match ($cmpStatus) {
    'approved' => 'Applied to the project when the client approved.',
    'rejected' => 'Not applied — the client rejected this estimate.',
    default    => 'Nothing changes until the client approves.',
};
?>
<div class="sg-compare-wrap">
    <table class="sg-compare">
        <thead>
            <tr>
                <th scope="col">Details</th>
                <th scope="col">Original</th>
                <th scope="col"><?= $cmpStatus === 'approved' ? 'Updated' : 'Proposed' ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row">Project Budget</th>
                <td data-label="Original"><?= ScopeRequest::formatMoney($cmpOriginal['budget']) ?></td>
                <td data-label="<?= $cmpStatus === 'approved' ? 'Updated' : 'Proposed' ?>">
                    <strong><?= ScopeRequest::formatMoney($cmpProposed['budget']) ?></strong>
                    <span class="sg-delta">+<?= ScopeRequest::formatMoney($cmpCost) ?></span>
                </td>
            </tr>
            <tr>
                <th scope="row">Deadline</th>
                <td data-label="Original"><?= $cmpDate($cmpOriginal['deadline']) ?></td>
                <td data-label="<?= $cmpStatus === 'approved' ? 'Updated' : 'Proposed' ?>">
                    <strong><?= $cmpDate($cmpProposed['deadline']) ?></strong>
                    <span class="sg-delta">+<?= $cmpDays ?> day<?= $cmpDays === 1 ? '' : 's' ?></span>
                </td>
            </tr>
        </tbody>
    </table>
    <p class="sg-muted sg-compare-caption sg-compare-<?= htmlspecialchars($cmpStatus) ?>"><?= $cmpCaption ?></p>
    <?php if (!$cmpOriginal['deadline'] && $cmpDays > 0 && $cmpStatus !== 'approved'): ?>
        <p class="sg-muted">The project has no deadline yet, so the extra days are counted from the approval date.</p>
    <?php endif; ?>
</div>
