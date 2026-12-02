<?php
// app/views/scope_guard/_track.php — the 5-step workflow with this request's position.
// Expects $request (status, reviewed_at).

$trkStatus = $request['status'];
$trkDone = [
    true,                                                        // 1 submitted
    $trkStatus !== 'pending' || !empty($request['reviewed_at']), // 2 reviewed
    $trkStatus !== 'pending',                                    // 3 estimated
    in_array($trkStatus, ['approved', 'rejected'], true),        // 4 client decided
    $trkStatus === 'approved',                                   // 5 project updated
];
$trkSteps = [
    ['bi-send',           'Submitted'],
    ['bi-eye',            'Reviewed'],
    ['bi-calculator',     'Estimated'],
    ['bi-hand-thumbs-up', $trkStatus === 'rejected' ? 'Rejected' : 'Client decision'],
    ['bi-shield-check',   $trkStatus === 'rejected' ? 'Project unchanged' : 'Budget &amp; deadline updated'],
];
$trkCurrent = array_search(false, $trkDone, true); // first unfinished step, or false when all done
// The step in progress is described as happening now, not as already done
$trkNow = [1 => 'Under review', 2 => 'Being estimated', 3 => 'Awaiting client decision'];
if (isset($trkNow[$trkCurrent])) $trkSteps[$trkCurrent][1] = $trkNow[$trkCurrent];
?>
<ol class="sg-track" aria-label="Request progress">
    <?php foreach ($trkSteps as $i => [$icon, $label]):
        $state = $trkDone[$i] ? 'done' : ($i === $trkCurrent ? 'current' : 'todo');
        if ($trkStatus === 'rejected' && $i >= 3) $state = $i === 3 ? 'stopped' : 'skipped'; // rejected: no green ticks past the estimate
    ?>
        <li class="sg-track-step is-<?= $state ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>>
            <span class="sg-track-node"><i class="bi <?= match ($state) { 'done' => 'bi-check-lg', 'stopped' => 'bi-x-lg', 'skipped' => 'bi-dash-lg', default => $icon } ?>"></i></span>
            <span class="sg-track-label"><small>Step <?= $i + 1 ?></small><?= $label ?></span>
        </li>
    <?php endforeach; ?>
</ol>
