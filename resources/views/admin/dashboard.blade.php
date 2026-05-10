@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard Management')

@section('content')

{{-- Welcome --}}
<div class="welcome-bar">
    <div>
        <h2 class="welcome-text">Welcome back, {{ Auth::user()->name }}! 👋</h2>
        <p class="welcome-sub">Here's what's happening with your supply inventory today.</p>
    </div>
    <div class="welcome-badge">
        <i class="fas fa-shield-halved"></i> Administrator
    </div>
</div>

{{-- Stat Cards --}}
<div class="stat-grid">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Items</span>
            <span class="stat-value" data-count="{{ $totalItems }}">0</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-boxes-stacked"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Stock</span>
            <span class="stat-value" data-count="{{ $totalStock }}">0</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-layer-group"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="stat-info">
            <span class="stat-label">Low Stock</span>
            <span class="stat-value" data-count="{{ $lowStock }}">0</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-triangle-exclamation"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Out of Stock</span>
            <span class="stat-value" data-count="{{ $outOfStock }}">0</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

{{-- Charts --}}
<div class="chart-grid">
    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h3 class="chart-title">Stock Levels by Category</h3>
                <p class="chart-sub">Current inventory per category</p>
            </div>
            <div class="chart-badge"><i class="fas fa-chart-bar"></i></div>
        </div>
        <div class="chart-body"><canvas id="barChart"></canvas></div>
    </div>
    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h3 class="chart-title">Stock Trend</h3>
                <p class="chart-sub">Last 7 days movement</p>
            </div>
            <div class="chart-badge"><i class="fas fa-chart-line"></i></div>
        </div>
        <div class="chart-body"><canvas id="lineChart"></canvas></div>
    </div>
</div>

{{-- Recent Transactions --}}
<div class="table-card">
    <div class="table-header">
        <div>
            <h3 class="chart-title">Recent Transactions</h3>
            <p class="chart-sub">Latest stock-out activity</p>
        </div>
        <a href="{{ route('admin.transactions.index') }}" class="btn-view-all">
            View All <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>TXN ID</th>
                    <th>Item</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Department</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentTransactions as $txn)
                <tr>
                    <td><span class="txn-id">TXN-{{ str_pad($txn->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                    <td><span class="item-name"><i class="fas fa-box"></i> {{ $txn->inventoryItem->name ?? '—' }}</span></td>
                    <td><span class="badge badge-out">Stock Out</span></td>
                    <td>{{ $txn->quantity }} {{ $txn->inventoryItem->unit ?? '' }}</td>
                    <td>{{ $txn->department->name ?? '—' }}</td>
                    <td>{{ $txn->created_at->format('M d, Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-row">
                        <i class="fas fa-inbox"></i> No transactions yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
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
</script>
@endpush