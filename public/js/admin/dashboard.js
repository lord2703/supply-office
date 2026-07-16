/* public/js/admin/dashboard.js — extracted from dashboard.blade.php inline script */

// Count-up animation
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

// Bar Chart
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($categoryData->pluck('category')) !!},
        datasets: [{
            label: 'Stock',
            data: {!! json_encode($categoryData->pluck('total')) !!},
            backgroundColor: ['rgba(59,130,246,.8)','rgba(34,197,94,.8)','rgba(245,158,11,.8)','rgba(168,85,247,.8)','rgba(239,68,68,.8)'],
            borderRadius: 8, borderSkipped: false,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { color: '#6B7280' }, border: { display: false } },
            y: { grid: { color: '#F3F4F6' }, ticks: { color: '#6B7280' }, border: { display: false } }
        }
    }
});

// Line Chart
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: {!! json_encode($trendData->pluck('date')) !!},
        datasets: [{
            label: 'Stock Out',
            data: {!! json_encode($trendData->pluck('total')) !!},
            borderColor: '#3B82F6', backgroundColor: 'rgba(59,130,246,.08)',
            borderWidth: 2.5, pointBackgroundColor: '#3B82F6',
            pointBorderColor: '#fff', pointBorderWidth: 2,
            pointRadius: 5, fill: true, tension: 0.4,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { color: '#6B7280' }, border: { display: false } },
            y: { grid: { color: '#F3F4F6' }, ticks: { color: '#6B7280' }, border: { display: false } }
        }
    }
});
