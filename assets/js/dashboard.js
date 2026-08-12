/**
 * Rendering Chart.js untuk Grafik Aktivitas Kamera pada Dashboard
 * Variabel `chartLabels`, `chartOnline`, `chartMotion`, `chartOffline`
 * disiapkan secara inline sebelum file ini dimuat (lihat index.php)
 */
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('activityChart');
    if (!ctx) return;

    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const gridColor = isDark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)';
    const textColor = isDark ? '#9aa5b1' : '#6b7280';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: window.chartLabels || [],
            datasets: [
                {
                    label: 'Online',
                    data: window.chartOnline || [],
                    borderColor: '#0a8a3f',
                    backgroundColor: 'rgba(10,138,63,.15)',
                    tension: .35,
                    fill: true,
                },
                {
                    label: 'Deteksi Gerakan',
                    data: window.chartMotion || [],
                    borderColor: '#f7941d',
                    backgroundColor: 'rgba(247,148,29,.15)',
                    tension: .35,
                    fill: true,
                },
                {
                    label: 'Offline / Error',
                    data: window.chartOffline || [],
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220,53,69,.12)',
                    tension: .35,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: textColor } },
            },
            scales: {
                x: { grid: { color: gridColor }, ticks: { color: textColor } },
                y: { grid: { color: gridColor }, ticks: { color: textColor }, beginAtZero: true },
            },
        },
    });
});
