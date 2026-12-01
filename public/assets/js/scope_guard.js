// public/assets/js/scope_guard.js — ScopeGuard progressive enhancements
//
//  form[data-async]      submit with Fetch, confirm first (data-confirm on form or button),
//                        show a spinner, render errors inline, follow the redirect on success
//  form[data-loading]    normal submit, but show a spinner and block double submits
//  select[data-autosubmit]  submit the filter form on change
//  input[data-max-bytes] reject oversized files before upload
//  .sg-live-preview      live "budget → new budget" preview on the estimate form
//
// Without JavaScript every form still posts normally; the server enforces all rules.
(function () {
    'use strict';

    // ── Confirmation dialog ───────────────────────────────────────────────────
    function confirmDialog(message, confirmLabel, tone) {
        return new Promise(function (resolve) {
            var dialog = document.createElement('dialog');
            dialog.className = 'sg-dialog';
            dialog.innerHTML =
                '<p class="sg-dialog-msg"></p>' +
                '<div class="sg-dialog-actions">' +
                '  <button type="button" class="btn-secondary" data-act="cancel">Cancel</button>' +
                '  <button type="button" data-act="ok"></button>' +
                '</div>';
            dialog.querySelector('.sg-dialog-msg').textContent = message;
            var ok = dialog.querySelector('[data-act="ok"]');
            ok.textContent = confirmLabel || 'Confirm';
            ok.className = tone === 'danger' ? 'btn-secondary sg-btn-danger' : 'btn-action-primary';

            function close(result) {
                dialog.close();
                dialog.remove();
                resolve(result);
            }
            dialog.addEventListener('click', function (e) {
                var act = e.target.closest('[data-act]');
                if (act) close(act.dataset.act === 'ok');
                else if (e.target === dialog) close(false); // backdrop click
            });
            dialog.addEventListener('cancel', function (e) { e.preventDefault(); close(false); });

            document.body.appendChild(dialog);
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
                ok.focus();
            } else {
                dialog.remove();
                resolve(window.confirm(message));
            }
        });
    }

    // ── Loading state ─────────────────────────────────────────────────────────
    function setLoading(form, button, loading) {
        form.querySelectorAll('button, input[type="submit"]').forEach(function (b) { b.disabled = loading; });
        form.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (!button) return;
        if (loading) {
            button.dataset.label = button.innerHTML;
            button.innerHTML = '<span class="sg-spinner" aria-hidden="true"></span> Working…';
        } else if (button.dataset.label) {
            button.innerHTML = button.dataset.label;
        }
    }

    function showError(form, message) {
        var box = form.querySelector('.sg-form-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'sg-form-error';
            box.setAttribute('role', 'alert');
            form.prepend(box);
        }
        box.textContent = message;
        box.hidden = false;
        box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    // ── Fetch-submitted forms ─────────────────────────────────────────────────
    document.addEventListener('submit', function (e) {
        var form = e.target;

        if (form.matches('form[data-loading]')) {
            if (form.dataset.submitting) { e.preventDefault(); return; }
            form.dataset.submitting = '1';
            setLoading(form, form.querySelector('button[type="submit"]'), true);
            return;
        }

        if (!form.matches('form[data-async]')) return;
        e.preventDefault();

        var button  = e.submitter || form.querySelector('button[type="submit"]');
        var source  = button && button.dataset.confirm ? button : form;
        var message = source.dataset.confirm;

        (message ? confirmDialog(message, source.dataset.confirmLabel, source.dataset.confirmTone) : Promise.resolve(true))
            .then(function (confirmed) {
                if (!confirmed) return;

                var body = new FormData(form);
                if (button && button.name) body.append(button.name, button.value);

                var errorBox = form.querySelector('.sg-form-error');
                if (errorBox) errorBox.hidden = true;
                setLoading(form, button, true);

                return fetch(form.action, {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(function (res) {
                        return res.json().catch(function () {
                            throw new Error(res.status === 403
                                ? 'Your session expired. Please reload the page and try again.'
                                : 'Unexpected server response (' + res.status + '). Please try again.');
                        });
                    })
                    .then(function (data) {
                        if (data.success) {
                            window.location.href = data.redirect; // server set a flash message
                            return;
                        }
                        setLoading(form, button, false);
                        showError(form, data.message || 'Something went wrong. Please try again.');
                    });
            })
            .catch(function (err) {
                setLoading(form, button, false);
                showError(form, err.message || 'Network error. Please check your connection and try again.');
            });
    });

    // ── Filters, file size, live estimate preview ─────────────────────────────
    document.addEventListener('change', function (e) {
        var el = e.target;
        if (el.matches('select[data-autosubmit]')) {
            el.form.submit();
        }
        if (el.matches('input[type="file"][data-max-bytes]') && el.files[0]) {
            var tooBig = el.files[0].size > Number(el.dataset.maxBytes);
            el.setCustomValidity(tooBig ? 'This file is larger than 5 MB.' : '');
            el.reportValidity();
        }
    });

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
