<?php
// app/views/scope_guard/_flash.php — success / error flash alerts shared by ScopeGuard pages

foreach (['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-triangle-fill'] as $flashType => $flashIcon):
    $flashMessage = Auth::getFlash($flashType);
    if ($flashMessage === null) {
        continue;
    }
?>
    <div class="flash-alert flash-alert-<?= $flashType ?>" role="alert">
        <div style="display:flex; align-items:center; gap:0.5rem;">
            <i class="bi <?= $flashIcon ?>"></i>
            <span><?= htmlspecialchars($flashMessage) ?></span>
        </div>
        <button type="button" class="flash-alert-close" onclick="this.parentElement.remove()" aria-label="Dismiss">&times;</button>
    </div>
<?php endforeach; ?>
