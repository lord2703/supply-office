// Admin dashboard.

// Starts the count-up animation and draws the charts.
function startDashboard() {
    document.querySelectorAll('.stat-value[data-count]').forEach(el => {
        const target = parseInt(el.dataset.count, 10);
        let current = 0;
        const step = Math.ceil(target / 60);
        const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current.toLocaleString();
            if (current >= target) clearInterval(timer);
        }, 16);
    });

    // Bar chart
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: window.DASHBOARD_DATA.categoryLabels,
            datasets: [{
                label: 'Stock',
                data: window.DASHBOARD_DATA.categoryTotals,
                backgroundColor: ['rgba(217,98,43,.85)','rgba(46,140,93,.85)','rgba(217,119,6,.85)','rgba(124,109,196,.85)','rgba(220,38,38,.85)'],
                borderRadius: 8, borderSkipped: false,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6E6759' }, border: { display: false } },
                y: { grid: { color: '#F0EBE1' }, ticks: { color: '#6E6759' }, border: { display: false } }
            }
        }
    });

    // Line chart
    new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: {
            labels: window.DASHBOARD_DATA.trendLabels,
            datasets: [{
                label: 'Stock Out',
                data: window.DASHBOARD_DATA.trendTotals,
                borderColor: '#D9622B', backgroundColor: 'rgba(217,98,43,.08)',
                borderWidth: 2.5, pointBackgroundColor: '#D9622B',
                pointBorderColor: '#fff', pointBorderWidth: 2,
                pointRadius: 5, fill: true, tension: 0.4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6E6759' }, border: { display: false } },
                y: { grid: { color: '#F0EBE1' }, ticks: { color: '#6E6759' }, border: { display: false } }
            }
        }
    });
}

(window.afterSignInTransition || (fn => fn()))(startDashboard);
