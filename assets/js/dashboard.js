/**
 * Grafik dashboard menggunakan Chart.js.
 * Data dikirim dari PHP melalui window.dashboardData.
 */
(function () {
    const d = window.dashboardData;
    if (!d || typeof Chart === 'undefined') return;

    Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui';
    Chart.defaults.color = '#64748b';

    // Donut: jumlah per status
    const statusEl = document.getElementById('statusChart');
    if (statusEl) {
        new Chart(statusEl, {
            type: 'doughnut',
            data: {
                labels: d.status.labels,
                datasets: [{ data: d.status.data, backgroundColor: d.status.colors, borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }],
            },
            options: {
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 16 } } },
            },
        });
    }

    // Bar: jumlah per kategori
    const catEl = document.getElementById('categoryChart');
    if (catEl) {
        new Chart(catEl, {
            type: 'bar',
            data: {
                labels: d.category.labels,
                datasets: [{ data: d.category.data, backgroundColor: d.category.colors.map((c) => c + 'cc'), hoverBackgroundColor: d.category.colors, borderRadius: 8, maxBarThickness: 42 }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } },
                },
            },
        });
    }

    // Line: tren 6 bulan
    const trendEl = document.getElementById('trendChart');
    if (trendEl) {
        const ctx = trendEl.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 160);
        gradient.addColorStop(0, 'rgba(99,102,241,.35)');
        gradient.addColorStop(1, 'rgba(99,102,241,0)');
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: d.trend.labels,
                datasets: [{ label: d.trend.label, data: d.trend.data, borderColor: '#6366f1', backgroundColor: gradient, fill: true, tension: 0.4, pointRadius: 3, pointBackgroundColor: '#6366f1' }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } },
                },
            },
        });
    }
})();
