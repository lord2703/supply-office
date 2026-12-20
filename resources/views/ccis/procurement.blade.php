<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Procurement — CCIS Portal</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/requests.css') }}">
    @if($tab === 'purchase-requests')
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/activity-designs.css') }}">
    @endif
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/procurement.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ppmp.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
    @include('partials.app-style')
</head>
<body>

<script src="{{ versioned_asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Procurement'])
        <div class="ccis-page-body" data-live-refresh>

            {{-- Tabs (each tab is its own page load) --}}
            <div class="procurement-tabs">
                <a href="{{ route('ccis.procurement.index', 'ppmp') }}"
                   class="procurement-tab {{ $tab === 'ppmp' ? 'active' : '' }}">
                    <i class="fas fa-calendar-check"></i> PPMP
                    @if($ppmpReturned = \App\Models\Ppmp::where('department_id', \App\Models\Department::ccisId())->where('status', 'returned')->count())
                    <span class="tab-badge" title="Returned by the Supply Office">{{ $ppmpReturned }}</span>
                    @endif
                </a>
                <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}"
                   class="procurement-tab {{ $tab === 'purchase-requests' ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Purchase Request
                    @php
                        // Purchase Requests waiting on CCIS's next step, plus partial
                        // offers waiting for an answer.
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

            {{-- The Purchase Request tab has its own alerts. --}}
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

            @if($tab === 'ppmp')
                @include('ccis.procurement._ppmp')
            @elseif($tab === 'purchase-requests')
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
    {{-- Errors from the Activity Design form. --}}
    activityFormHasErrors: @json($errors->hasAny(['name', 'attachment'])),
    activityAllowedCategories: @json(\App\Models\Activity::ALLOWED_ITEM_CATEGORIES),
};
</script>
<script src="{{ versioned_asset('js/ccis/requests.js') }}"></script>
@elseif($tab === 'ppmp')
<script src="{{ versioned_asset('js/ccis/ppmp.js') }}"></script>
@else
<script src="{{ versioned_asset('js/ccis/procurement.js') }}"></script>
@endif
</body>
</html>