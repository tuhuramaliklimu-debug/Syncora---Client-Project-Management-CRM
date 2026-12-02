// public/assets/js/reports.js — Reports page: print button, custom-range switch, monthly chart
(function () {
    'use strict';

    document.querySelectorAll('[data-print]').forEach(function (b) {
        b.addEventListener('click', function () { window.print(); });
    });

    // Editing a date means "custom range"; picking a preset applies it straight away.
    var form = document.querySelector('[data-report-filters]');
    if (form) {
        var preset = form.querySelector('[data-preset]');
        form.querySelectorAll('input[type="date"]').forEach(function (input) {
            input.addEventListener('change', function () { preset.value = 'custom'; });
        });
        preset.addEventListener('change', function () {
            if (preset.value !== 'custom') form.submit();
        });
    }

    var canvas = document.getElementById('rpMonthly');
    if (!canvas || typeof window.Chart === 'undefined') return;

    var rows = JSON.parse(canvas.dataset.chart);
    var cur  = canvas.dataset.currency;
    var fmt  = function (v) { return cur + Number(v).toLocaleString(undefined, { maximumFractionDigits: 0 }); };

    new window.Chart(canvas, {
        data: {
            labels: rows.map(function (r) { return r.label; }),
            datasets: [
                { type: 'bar', label: 'Invoiced', data: rows.map(function (r) { return r.invoiced; }),
                  backgroundColor: '#ABC6E7', borderRadius: 6, maxBarThickness: 36, order: 2 },
                { type: 'line', label: 'Collected', data: rows.map(function (r) { return r.collected; }),
                  borderColor: '#47B881', backgroundColor: '#47B881', tension: 0.3, pointRadius: 4, order: 1 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true } },
                tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + fmt(c.parsed.y); } } }
            },
            scales: {
                y: { beginAtZero: true, ticks: { callback: fmt }, grid: { color: '#EEF1F5' } },
                x: { grid: { display: false } }
            }
        }
    });
})();
