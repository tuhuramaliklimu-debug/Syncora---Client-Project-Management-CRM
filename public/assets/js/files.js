// public/assets/js/files.js — Files module upload form
//
//  form[data-upload]  lists chosen files (name + size), flags wrong types / oversized files
//                     before sending, drag & drop onto .fl-drop, uploads with a progress bar
//                     (XHR, because fetch() cannot report upload progress), shows errors inline.
// Shared confirm/async behaviour for share/delete/edit comes from forms.js.
// The server re-validates everything; without JavaScript the form posts normally.
(function () {
    'use strict';

    var form = document.querySelector('form[data-upload]');
    if (!form) return;

    var input    = form.querySelector('input[type="file"]');
    var list     = form.querySelector('.fl-selected');
    var drop     = form.querySelector('.fl-drop');
    var progress = form.querySelector('.fl-progress');
    var bar      = progress.querySelector('.fl-progress-bar span');
    var label    = progress.querySelector('.fl-progress-label');
    var errorBox = form.querySelector('.form-error-box');
    var button   = form.querySelector('button[type="submit"]');

    var maxBytes = Number(form.dataset.maxBytes);
    var maxFiles = Number(form.dataset.maxFiles);
    var allowed  = form.dataset.allowed.split(',');

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function problemWith(file) {
        var ext = file.name.indexOf('.') > -1 ? file.name.split('.').pop().toLowerCase() : '';
        if (allowed.indexOf(ext) === -1) return 'file type not allowed';
        if (file.size === 0) return 'empty file';
        if (file.size > maxBytes) return 'larger than ' + formatSize(maxBytes);
        return '';
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = !message;
        if (message) errorBox.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function render() {
        list.innerHTML = '';
        var files = Array.prototype.slice.call(input.files);
        var problems = 0;
        files.forEach(function (file) {
            var issue = problemWith(file);
            if (issue) problems++;
            var li = document.createElement('li');
            if (issue) li.className = 'is-invalid';
            li.innerHTML = '<i aria-hidden="true"></i><span class="fl-sel-name"></span><span class="fl-sel-meta"></span>';
            li.querySelector('i').className = 'bi ' + (issue ? 'bi-exclamation-circle' : 'bi-file-earmark-check');
            li.querySelector('.fl-sel-name').textContent = file.name;
            li.querySelector('.fl-sel-meta').textContent = issue || formatSize(file.size);
            list.appendChild(li);
        });

        var message = '';
        if (files.length > maxFiles) message = 'You can upload at most ' + maxFiles + ' files at once.';
        else if (problems === 1) message = 'One file cannot be uploaded. Remove it or choose again.';
        else if (problems > 1) message = problems + ' files cannot be uploaded. Choose again.';
        input.setCustomValidity(message);
        showError(message);
    }

    input.addEventListener('change', render);

    ['dragenter', 'dragover'].forEach(function (type) {
        drop.addEventListener(type, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (type) {
        drop.addEventListener(type, function () { drop.classList.remove('is-over'); });
    });
    drop.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.dataTransfer && e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            render();
        }
    });

    function setBusy(busy) {
        button.disabled = busy;
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
        progress.hidden = !busy;
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;

        showError('');
        setBusy(true);
        bar.style.width = '0%';
        label.textContent = 'Uploading… 0%';

        var xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.addEventListener('progress', function (ev) {
            if (!ev.lengthComputable) return;
            var pct = Math.round(ev.loaded / ev.total * 100);
            bar.style.width = pct + '%';
            label.textContent = pct < 100 ? 'Uploading… ' + pct + '%' : 'Checking files…';
        });

        xhr.addEventListener('load', function () {
            var data = null;
            try { data = JSON.parse(xhr.responseText); } catch (err) { /* not JSON */ }
            if (data && data.success) {
                label.textContent = 'Done';
                window.location.href = data.redirect;
                return;
            }
            setBusy(false);
            showError(data && data.message ? data.message
                : xhr.status === 403 ? 'Your session expired. Please reload the page and try again.'
                : 'Unexpected server response (' + xhr.status + '). Please try again.');
        });

        xhr.addEventListener('error', function () {
            setBusy(false);
            showError('Network error. Please check your connection and try again.');
        });

        xhr.send(new FormData(form));
    });
})();
