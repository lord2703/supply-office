<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Procurement — CCIS Portal</title>
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/requests.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/procurement.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<script src="{{ asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Procurement'])
        <div class="ccis-page-body">

            {{-- ══ TAB NAVIGATION ══
                 Full page navigation per tab (not AJAX) — same approach as
                 Admin's Procurement page, for the same reason: each tab's
                 own data/modals/JS load fresh, nothing collides. ══ --}}
            <div class="procurement-tabs">
                <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}"
                   class="procurement-tab {{ $tab === 'purchase-requests' ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Purchase Request
                </a>
                <a href="{{ route('ccis.procurement.index', 'purchase-orders') }}"
                   class="procurement-tab {{ $tab === 'purchase-orders' ? 'active' : '' }}">
                    <i class="fas fa-file-contract"></i> Purchase Order
                </a>
                <a href="{{ route('ccis.procurement.index', 'inspections') }}"
                   class="procurement-tab {{ $tab === 'inspections' ? 'active' : '' }}">
                    <i class="fas fa-clipboard-check"></i> Inspection (IAR)
                </a>
                <a href="{{ route('ccis.procurement.index', 'requisitions') }}"
                   class="procurement-tab {{ $tab === 'requisitions' ? 'active' : '' }}">
                    <i class="fas fa-dolly"></i> Requisition (RIS)
                </a>
            </div>

            @if(session('success'))
                <div class="ccis-alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif

            @if($tab === 'purchase-requests')
                @include('ccis.procurement._purchase-requests')
            @elseif($tab === 'purchase-orders')
                @include('ccis.procurement._purchase-orders')
            @elseif($tab === 'inspections')
                @include('ccis.procurement._inspections')
            @elseif($tab === 'requisitions')
                @include('ccis.procurement._requisitions')
            @endif

        </div>
    </main>
</div>

<script src="{{ asset('js/ccis/procurement.js') }}"></script>
</body>
</html>