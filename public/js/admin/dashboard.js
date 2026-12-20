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
                backgroundColor: '#E0602E',
                maxBarThickness: 64, borderRadius: 6, borderSkipped: false,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6C6C70' }, border: { display: false } },
                y: { grid: { color: '#E5E5EA' }, ticks: { color: '#6C6C70' }, border: { display: false } }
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
                borderColor: '#E0602E', backgroundColor: 'rgba(224,96,46,.1)',
                borderWidth: 2.5, pointBackgroundColor: '#E0602E',
                pointBorderColor: '#fff', pointBorderWidth: 2,
                pointRadius: 5, fill: true, tension: 0.4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6C6C70' }, border: { display: false } },
                y: { grid: { color: '#E5E5EA' }, ticks: { color: '#6C6C70' }, border: { display: false } }
            }
        }
    });
}

(window.afterSignInTransition || (fn => fn()))(startDashboard);
