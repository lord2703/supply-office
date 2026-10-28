<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Dashboard — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/dashboard.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js" integrity="sha384-jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ" crossorigin="anonymous"></script>
</head>
<body>
@include('partials.sign-in-transition', ['portal' => 'admin'])

<script src="{{ versioned_asset('js/browser-check.js') }}"></script>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Dashboard Management'])
        <div class="page-body" data-live-refresh>

{{-- Welcome --}}
<div class="welcome-bar">
    <div>
        <h2 class="welcome-text">Welcome back, {{ Auth::user()->name }}! <i class="fas fa-circle-check" style="color:var(--orange);"></i></h2>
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
            <span class="stat-value" data-count="{{ $totalItems }}">{{ number_format($totalItems) }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-boxes-stacked"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Stock</span>
            <span class="stat-value" data-count="{{ $totalStock }}">{{ number_format($totalStock) }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-layer-group"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="stat-info">
            <span class="stat-label">Low Stock</span>
            <span class="stat-value" data-count="{{ $lowStock }}">{{ number_format($lowStock) }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-triangle-exclamation"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Out of Stock</span>
            <span class="stat-value" data-count="{{ $outOfStock }}">{{ number_format($outOfStock) }}</span>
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
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentTransactions as $txn)
                <tr>
                    <td><span class="txn-id">{{ $txn->txn_no }}</span></td>
                    <td><span class="item-name"><i class="fas fa-box"></i> {{ $txn->inventoryItem->name ?? '—' }}</span></td>
                    <td><span class="badge badge-out">Stock Out</span></td>
                    <td>{{ $txn->quantity }} {{ $txn->inventoryItem->unit ?? '' }}</td>
                    <td>{{ $txn->created_at->format('M d, Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="empty-row">
                        <i class="fas fa-inbox"></i> No transactions yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

        </div>
    </main>
</div>

<script>
window.DASHBOARD_DATA = {
    categoryLabels: @json($categoryData->pluck('category')),
    categoryTotals: @json($categoryData->pluck('total')),
    trendLabels:    @json($trendData->pluck('date')),
    trendTotals:    @json($trendData->pluck('total')),
};
</script>
<script src="{{ versioned_asset('js/admin/dashboard.js') }}"></script>
</body>
</html>