// public/assets/js/invoices.js — Invoice-only behaviour.
// Shared form handling (Fetch submit, confirm dialog, spinners) lives in forms.js.
//
//  [data-items]          add/remove line items and preview totals (server recalculates on save)
//  [data-project-select] show the selected project's client, budget and amount already invoiced
//  [data-fill-amount]    fill the payment amount with the full outstanding balance
//  [data-print]          print the invoice (or save it as PDF from the print dialog)
(function () {
    'use strict';

    // Integer cents to avoid floating-point drift, mirroring Invoice::calculateTotals().
    function toCents(value) {
        var n = parseFloat(value);
        return isFinite(n) ? Math.round(n * 100) : 0;
    }

    function format(currency, cents) {
        return currency + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function initItems(editor) {
        var body     = editor.querySelector('[data-items-body]');
        var template = editor.closest('form').querySelector('[data-item-template]');
        var form     = editor.closest('form');
        var currency = editor.dataset.currency;
        var nextIndex = body.querySelectorAll('[data-item-row]').length;

        function recalc() {
            var subtotal = 0;
            body.querySelectorAll('[data-item-row]').forEach(function (row) {
                var qty   = toCents(row.querySelector('[data-qty]').value);
                var price = toCents(row.querySelector('[data-price]').value);
                var line  = Math.round(qty * price / 100);
                subtotal += line;
                row.querySelector('[data-line-total]').textContent = line ? format(currency, line) : '—';
            });
            var tax = Math.round(subtotal * toCents(form.querySelector('[data-tax]').value) / 10000);
            form.querySelector('[data-subtotal]').textContent   = format(currency, subtotal);
            form.querySelector('[data-tax-amount]').textContent = format(currency, tax);
            form.querySelector('[data-total]').textContent      = format(currency, subtotal + tax);
            updateRemoveButtons();
        }

        function updateRemoveButtons() {
            var rows = body.querySelectorAll('[data-item-row]');
            rows.forEach(function (row) { row.querySelector('[data-remove-item]').disabled = rows.length === 1; });
        }

        editor.querySelector('[data-add-item]').addEventListener('click', function () {
            var html = template.innerHTML.replace(/__N__/g, String(nextIndex++));
            body.insertAdjacentHTML('beforeend', html);
            body.lastElementChild.querySelector('input').focus();
            recalc();
        });

        body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-item]');
            if (!btn || body.querySelectorAll('[data-item-row]').length === 1) return;
            btn.closest('[data-item-row]').remove();
            recalc();
        });

        form.addEventListener('input', recalc);
        recalc();
    }

    function initProjectHint(select) {
        var hint = select.closest('.form-group').querySelector('[data-project-hint]');
        function update() {
            var opt = select.selectedOptions[0];
            if (!opt || !opt.value) { hint.textContent = ''; return; }
            hint.textContent = 'Client: ' + opt.dataset.client + ' · Budget ' + opt.dataset.budget +
                ' · Already invoiced ' + opt.dataset.invoiced;
        }
        select.addEventListener('change', update);
        update();
    }

    document.querySelectorAll('[data-items]').forEach(initItems);
    document.querySelectorAll('[data-project-select]').forEach(initProjectHint);

    document.addEventListener('click', function (e) {
        var fill = e.target.closest('[data-fill-amount]');
        if (fill) {
            var input = fill.closest('form').querySelector('[name="amount"]');
            input.value = fill.dataset.fillAmount;
            input.focus();
        }
        if (e.target.closest('[data-print]')) {
            window.print();
        }
    });
})();
