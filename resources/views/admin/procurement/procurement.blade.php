<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Procurement — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    @if($tab === 'activity-designs')
    {{-- Activity Design tab — the former standalone page's own styles. --}}
    <link rel="stylesheet" href="{{ asset('css/admin/ccis-requests.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/activity-designs.css') }}">
    @elseif($tab === 'purchase-requests')
    {{-- The Purchase Request tab is the former standalone "CCIS Requests"
         page — it keeps its own stylesheet, loaded alone so the PO/IAR/RIS
         styles can't clash with it. --}}
    <link rel="stylesheet" href="{{ asset('css/admin/ccis-requests.css') }}">
    @else
    {{-- PO/IAR/RIS stylesheets — safe to load together since only one
         tab's markup is ever in the DOM at a time (see @if/@elseif below),
         and they already share the same admin design system. --}}
    <link rel="stylesheet" href="{{ asset('css/admin/pr.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/purchase-order.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/iar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/ris.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/admin/procurement.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Procurement'])
        <div class="page-body">

            {{-- ══ TAB NAVIGATION ══════════════════════════════════
                 Full page navigation per tab (not AJAX) — each tab's
                 own data, modals, and JS load fresh, so nothing from
                 one tab can collide with another's element IDs. ══ --}}
            <div class="procurement-tabs">
                <a href="{{ route('admin.procurement.index', 'purchase-requests') }}"
                   class="procurement-tab {{ $tab === 'purchase-requests' ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Purchase Request
                    @php
                        $prPending = \App\Models\ItemRequest::where('status', 'pending')->count();
                    @endphp
                    @if($prPending > 0)
                    <span class="tab-badge">{{ $prPending }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.procurement.index', 'activity-designs') }}"
                   class="procurement-tab {{ $tab === 'activity-designs' ? 'active' : '' }}">
                    <i class="fas fa-clipboard-list"></i> Activity Design
                    @php
                        $adPendingCount = \App\Models\Activity::where('status', 'pending')->count();
                    @endphp
                    @if($adPendingCount > 0)
                    <span class="tab-badge">{{ $adPendingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.procurement.index', 'purchase-orders') }}"
                   class="procurement-tab {{ $tab === 'purchase-orders' ? 'active' : '' }}">
                    <i class="fas fa-file-contract"></i> Purchase Order
                </a>
                <a href="{{ route('admin.procurement.index', 'inspections') }}"
                   class="procurement-tab {{ $tab === 'inspections' ? 'active' : '' }}">
                    <i class="fas fa-clipboard-check"></i> Inspection (IAR)
                </a>
                <a href="{{ route('admin.procurement.index', 'requisitions') }}"
                   class="procurement-tab {{ $tab === 'requisitions' ? 'active' : '' }}">
                    <i class="fas fa-dolly"></i> Requisition (RIS)
                </a>
            </div>

            @if($tab === 'purchase-requests')
                @include('admin.procurement._purchase-requests')
            @elseif($tab === 'activity-designs')
                @include('admin.procurement._activity-designs')
            @elseif($tab === 'purchase-orders')
                @include('admin.procurement._purchase-orders')
            @elseif($tab === 'inspections')
                @include('admin.procurement._inspections')
            @elseif($tab === 'requisitions')
                @include('admin.procurement._requisitions')
            @endif

        </div>
    </main>
</div>

{{-- Only the active tab's PAGE_CONFIG + JS load — each tab's script
     sets window.PAGE_CONFIG itself, so loading more than one at once would
     have the last one silently clobber the others. --}}
@if($tab === 'purchase-requests')
<script>
window.PAGE_CONFIG = {
    liveUrl: '{{ route("admin.ccis-requests.live") }}',
    hasValidationErrors: @json($errors->any())
};
</script>
<script src="{{ asset('js/admin/ccis-requests.js') }}"></script>
@elseif($tab === 'activity-designs')
<script src="{{ asset('js/admin/activity-designs.js') }}"></script>
@elseif($tab === 'purchase-orders')
<script>
window.PAGE_CONFIG = {
    hasValidationErrors: @json($errors->any()),
    isDeliverError: @json($errors->has('signatory'))
};
</script>
<script src="{{ asset('js/admin/purchase-order.js') }}"></script>
@elseif($tab === 'inspections')
<script>
window.PAGE_CONFIG = { hasValidationErrors: @json($errors->any()) };
</script>
<script src="{{ asset('js/admin/iar.js') }}"></script>
@elseif($tab === 'requisitions')
<script>
window.PAGE_CONFIG = {
    hasValidationErrors: @json($errors->any()),
    isIssueError: @json($errors->has('quantity_issued'))
};
</script>
<script src="{{ asset('js/admin/ris.js') }}"></script>
@endif
</body>
</html>
