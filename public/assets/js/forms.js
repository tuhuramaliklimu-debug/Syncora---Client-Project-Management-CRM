// public/assets/js/forms.js — Shared form enhancements (ScopeGuard, Invoices, …)
//
//  form[data-async]         submit with Fetch; confirm first when data-confirm is set on the
//                           form or the clicked button (data-confirm-label, data-confirm-tone="danger");
//                           spinner while working; errors shown inline in .form-error-box;
//                           on success follow the JSON `redirect` (the server sets a flash message)
//  form[data-loading]       normal submit, with a spinner and double-submit protection
//  form[data-confirm]:not([data-async])  normal submit after the confirmation dialog
//  select[data-autosubmit]  submit the parent form on change
//  input[data-max-bytes]    reject oversized files before upload
//
// Without JavaScript every form still posts normally; the server enforces all rules.
(function () {
    'use strict';

    function confirmDialog(message, confirmLabel, tone) {
        return new Promise(function (resolve) {
            var dialog = document.createElement('dialog');
            dialog.className = 'app-dialog';
            dialog.innerHTML =
                '<p class="app-dialog-msg"></p>' +
                '<div class="app-dialog-actions">' +
                '  <button type="button" class="btn-secondary" data-act="cancel">Cancel</button>' +
                '  <button type="button" data-act="ok"></button>' +
                '</div>';
            dialog.querySelector('.app-dialog-msg').textContent = message;
            var ok = dialog.querySelector('[data-act="ok"]');
            ok.textContent = confirmLabel || 'Confirm';
            ok.className = tone === 'danger' ? 'btn-secondary btn-danger-soft' : 'btn-action-primary';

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

    function setLoading(form, button, loading) {
        form.querySelectorAll('button, input[type="submit"]').forEach(function (b) { b.disabled = loading; });
        form.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (!button) return;
        if (loading) {
            button.dataset.label = button.innerHTML;
            button.innerHTML = '<span class="app-spinner" aria-hidden="true"></span> Working…';
        } else if (button.dataset.label) {
            button.innerHTML = button.dataset.label;
        }
    }

    function showError(form, message) {
        var box = form.querySelector('.form-error-box');
        if (!box) {
            box = document.createElement('div');
            box.className = 'form-error-box';
            box.setAttribute('role', 'alert');
            form.prepend(box);
        }
        box.textContent = message;
        box.hidden = false;
        box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function confirmFor(form, button) {
        var source = button && button.dataset.confirm ? button : form;
        var message = source.dataset.confirm;
        return message
            ? confirmDialog(message, source.dataset.confirmLabel, source.dataset.confirmTone)
            : Promise.resolve(true);
    }

    function submitAsync(form, button) {
        var body = new FormData(form);
        if (button && button.name) body.append(button.name, button.value);

        var errorBox = form.querySelector('.form-error-box');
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
                    window.location.href = data.redirect;
                    return;
                }
                setLoading(form, button, false);
                showError(form, data.message || 'Something went wrong. Please try again.');
            })
            .catch(function (err) {
                setLoading(form, button, false);
                showError(form, err.message || 'Network error. Please check your connection and try again.');
            });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        var button = e.submitter || form.querySelector('button[type="submit"]');

        if (form.dataset.confirmed) {           // second pass after a confirmed plain submit
            delete form.dataset.confirmed;
            return;
        }

        if (form.matches('form[data-async]')) {
            e.preventDefault();
            confirmFor(form, button).then(function (ok) { if (ok) submitAsync(form, button); });
            return;
        }

        if (form.matches('form[data-confirm]')) {
            e.preventDefault();
            confirmFor(form, button).then(function (ok) {
                if (!ok) return;
                form.dataset.confirmed = '1';
                setLoading(form, button, true);
                HTMLFormElement.prototype.submit.call(form);
            });
            return;
        }

        if (form.matches('form[data-loading]')) {
            if (form.dataset.submitting) { e.preventDefault(); return; }
            form.dataset.submitting = '1';
            setLoading(form, button, true);
        }
    });

    document.addEventListener('change', function (e) {
        var el = e.target;
        if (el.matches('select[data-autosubmit]')) {
            el.form.submit();
        }
        if (el.matches('input[type="file"][data-max-bytes]') && el.files[0]) {
            var limit = Number(el.dataset.maxBytes);
            el.setCustomValidity(el.files[0].size > limit
                ? 'This file is larger than ' + Math.round(limit / 1048576) + ' MB.' : '');
            el.reportValidity();
        }
    });

    // Restore buttons if the user comes back via the browser's back/forward cache
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-loading]').forEach(function (form) {
            delete form.dataset.submitting;
            setLoading(form, form.querySelector('button[type="submit"]'), false);
        });
    });

    window.SyncoraForms = { confirm: confirmDialog };
})();
