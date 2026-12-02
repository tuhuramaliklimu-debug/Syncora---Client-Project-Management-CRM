// public/assets/js/scope_guard.js — ScopeGuard-only behaviour.
// Shared form handling (Fetch submit, confirm dialog, spinners) lives in forms.js.
//
//  .sg-live-preview  live "budget → new budget, deadline → new deadline" preview
//                    on the freelancer's estimate form
(function () {
    'use strict';

    function formatMoney(currency, amount) {
        return currency + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updatePreview(preview) {
        var form     = preview.closest('form');
        var cost     = parseFloat(form.querySelector('[name="estimated_cost"]').value) || 0;
        var days     = parseInt(form.querySelector('[name="estimated_days"]').value, 10) || 0;
        var budget   = parseFloat(preview.dataset.budget) || 0;
        var deadline = preview.dataset.deadline;
        var currency = preview.dataset.currency;

        var text = 'If approved: budget ' + formatMoney(currency, budget) + ' → ' + formatMoney(currency, budget + cost);
        if (days > 0) {
            var base = deadline ? new Date(deadline + 'T00:00:00') : new Date();
            base.setDate(base.getDate() + days);
            text += ', deadline ' + (deadline || 'not set') + ' → ' + base.toLocaleDateString('en-CA');
        }
        preview.textContent = text + '.';
    }

    document.querySelectorAll('.sg-live-preview').forEach(function (preview) {
        preview.closest('form').addEventListener('input', function () { updatePreview(preview); });
        updatePreview(preview);
    });
})();
