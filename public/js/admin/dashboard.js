/* ============================================================
   Supply Office — Admin Dashboard Scripts
   public/js/admin/dashboard.js
   ============================================================ */

/* ── Current Date ──────────────────────────────────────────── */
(function () {
    const el = document.getElementById('currentDate');
    if (!el) return;
    const now = new Date();
    el.textContent = now.toLocaleDateString('en-US', {
        weekday: 'short', year: 'numeric', month: 'long', day: 'numeric'
    });
})();


/* ── Sidebar Toggle (mobile) ───────────────────────────────── */
(function () {
    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });

    // Close on outside click
    document.addEventListener('click', (e) => {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
})();


/* ── Animated Count-Up ─────────────────────────────────────── */
(function () {
    const counters = document.querySelectorAll('.stat-value[data-count]');

    const animateCount = (el) => {
        const target   = parseInt(el.dataset.count, 10);
        const duration = 1200;
        const step     = 16;
        const increment = target / (duration / step);
        let current = 0;

        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            el.textContent = Math.floor(current).toLocaleString();
        }, step);
    };

    // Use Intersection Observer to trigger when visible
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCount(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.3 });

    counters.forEach(c => observer.observe(c));
})();


/* ── Bar Chart — Stock Levels by Category ──────────────────── */
(function () {
    const ctx = document.getElementById('barChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Stationery', 'Furniture', 'Cleaning', 'Electronics', 'Others'],
            datasets: [{
                label: 'Stock Level',
                data: [200, 105, 175, 130, 80],
                backgroundColor: [
                    'rgba(59,130,246,0.80)',
                    'rgba(34,197,94,0.80)',
                    'rgba(245,158,11,0.80)',
                    'rgba(168,85,247,0.80)',
                    'rgba(239,68,68,0.80)',
                ],
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1A1D23',
                    titleColor: '#fff',
                    bodyColor: 'rgba(255,255,255,0.7)',
                    padding: 12,
                    cornerRadius: 10,
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#6B7280', font: { size: 12 } },
                    border: { display: false }
                },
                y: {
                    grid: { color: '#F3F4F6' },
                    ticks: { color: '#6B7280', font: { size: 12 } },
                    border: { display: false }
                }
            }
        }
    });
})();


/* ── Line Chart — Stock Trend (Last 7 Days) ────────────────── */
(function () {
    const ctx = document.getElementById('lineChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Total Stock',
                data: [100, 270, 420, 480, 550, 560, 640],
                borderColor: '#3B82F6',
                backgroundColor: 'rgba(59,130,246,0.08)',
                borderWidth: 2.5,
                pointBackgroundColor: '#3B82F6',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1A1D23',
                    titleColor: '#fff',
                    bodyColor: 'rgba(255,255,255,0.7)',
                    padding: 12,
                    cornerRadius: 10,
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#6B7280', font: { size: 12 } },
                    border: { display: false }
                },
                y: {
                    grid: { color: '#F3F4F6' },
                    ticks: { color: '#6B7280', font: { size: 12 } },
                    border: { display: false }
                }
            }
        }
    });
})();