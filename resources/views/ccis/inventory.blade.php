<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>My Inventory — CCIS Portal</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/inventory.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<script src="{{ versioned_asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'My Inventory'])
        <div class="ccis-page-body" data-live-refresh>

{{-- Summary --}}
<div class="ccis-stat-grid" style="margin-bottom:20px">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div>
            <div class="ccis-stat-label">Item Types on Hand</div>
            <div class="ccis-stat-value">{{ $totalItems }}</div>
        </div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-layer-group"></i></div>
        <div>
            <div class="ccis-stat-label">Total Units on Hand</div>
            <div class="ccis-stat-value">{{ $totalUnits }}</div>
        </div>
    </div>
</div>

{{-- Note --}}
<div class="ccis-card" style="margin-bottom:20px;background:var(--ccis-light);border-color:#BBF7D0">
    <div style="display:flex;gap:10px;align-items:flex-start;font-size:13px;color:#15803D">
        <i class="fas fa-circle-info" style="margin-top:2px"></i>
        <span>
            This is CCIS's own supply on hand, separate from the Supply Office's central stockroom.
            Quantities here increase automatically whenever the Supply Office issues an approved request to CCIS.
            To request more of an item, go to <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}" style="color:#15803D;font-weight:700">Purchase Requests</a>.
        </span>
    </div>
</div>

{{-- Stock Table --}}
<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            <i class="fas fa-boxes-stacked"></i> CCIS Supply on Hand
        </div>
        <div class="ccis-search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="stockSearch" autocomplete="off" placeholder="Search items...">
        </div>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table" id="stockTable">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Quantity on Hand</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stock as $row)
                <tr>
                    <td style="font-weight:600">{{ $row->inventoryItem->name ?? '—' }}</td>
                    <td>{{ $row->inventoryItem->category ?? '—' }}</td>
                    <td>{{ $row->inventoryItem->unit ?? '—' }}</td>
                    <td><strong style="color:var(--ccis-primary)">{{ $row->quantity }}</strong></td>
                    <td style="color:#64748b;font-size:12.5px">{{ $row->updated_at->format('M d, Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="ccis-empty-row">
                        <i class="fas fa-inbox"></i> No supply on hand yet.
                        <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}" style="color:var(--ccis-primary);font-weight:600;margin-left:6px">Submit a request →</a>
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

<script src="{{ versioned_asset('js/ccis/inventory.js') }}"></script>
</body>
</html>