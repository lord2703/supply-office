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
    @if($tab === 'purchase-requests')
    <link rel="stylesheet" href="{{ asset('css/ccis/activity-designs.css') }}">
    @endif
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
                {{-- POs are raised from whatever part of a Purchase Request
                     stock couldn't cover ("Raise PO" on that tab). --}}
                <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}"
                   class="procurement-tab {{ $tab === 'purchase-requests' ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Purchase Request
                    @php
                        // PRs waiting on CCIS's next move (raise PO, confirm
                        // delivery, request RIS, confirm receipt) + legacy
                        // partial offers awaiting agree/decline.
                        $prAction = \App\Models\ItemRequest::where('requester_id', Auth::id())
                            ->whereIn('status', ['approved', 'partial_offered'])
                            ->whereNull('confirmed_received_at')
                            ->with('purchaseOrders.iar.requisitions')->get()
                            ->filter(fn($r) => $r->status === 'partial_offered'
                                            || ($r->procurementProgress()['actor'] ?? null) === 'ccis')
                            ->count();
                    @endphp
                    @if($prAction > 0)
                    <span class="tab-badge" title="Purchase Requests waiting for your next step">{{ $prAction }}</span>
                    @endif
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

            {{-- The Purchase Request tab shows its own alerts inside its card. --}}
            @if($tab !== 'purchase-requests')
            @if(session('success'))
                <div class="ccis-alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
            @endif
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

@if($tab === 'purchase-requests')
<script>
window.PAGE_CONFIG = {
    liveUrl: @json(route('ccis.requests.live')),
    hasValidationErrors: @json($errors->any()),
    {{-- The Activity Design form's fields ('name', 'attachment') don't
         overlap with the Purchase Request form's fields at all, so
         checking for errors on those is a reliable way to tell which
         modal to reopen. --}}
    activityFormHasErrors: @json($errors->hasAny(['name', 'attachment'])),
    activityAllowedCategories: @json(\App\Models\Activity::ALLOWED_ITEM_CATEGORIES),
};
</script>
<script src="{{ asset('js/ccis/requests.js') }}"></script>
@else
<script src="{{ asset('js/ccis/procurement.js') }}"></script>
@endif
</body>
</html>