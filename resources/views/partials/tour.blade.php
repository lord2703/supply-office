{{-- First-time tour on the dashboard. Opens once per account, or from the User Guide. Needs $portal. --}}
@if(request()->boolean('tour') || !Auth::user()->tour_seen_at)
@php
    $isCcis = $portal === 'ccis.';

    // Each step: title, text, and what to point at. "phone" is used when the menu link isn't on screen.
    $phoneMenu = $isCcis
        ? ['target' => '.ios-tabbar a[href="' . route('ccis.profile') . '"]', 'text' => 'On this screen, find it under Profile.']
        : ['target' => '[data-ios-more]', 'text' => 'On this screen, find it under More.'];
    $welcome = [
        'title' => 'Welcome, ' . Auth::user()->name . '!',
        'text'  => 'This short tour shows where everything is. It takes about a minute, and you can see it again from the User Guide.',
    ];
    $closing = [
        [
            'title'  => 'Notifications',
            'text'   => 'The bell tells you when something needs you. Click a notification to go straight to it.',
            'target' => $isCcis ? '#ccisNotifBtn' : '#notifBtn',
        ],
        [
            'title' => 'User Guide',
            'text'  => 'Forgot how to do something? The steps are here, and you can start this tour again.',
            'href'  => route($portal . 'guide'),
            'phone' => $phoneMenu,
        ],
    ];

    $steps = $isCcis ? [
        $welcome,
        [
            'title' => 'Procurement',
            'text'  => 'Prepare the PPMP first, then ask for supplies with New Purchase Request. The progress bar on each request says whose turn it is.',
            'href'  => route('ccis.procurement.index'),
        ],
        [
            'title' => 'How a request moves',
            'list'  => [
                'You prepare the PPMP for the year, and the Supply Office approves it.',
                'You send a Purchase Request, and the Supply Office approves it.',
                'You raise the Purchase Order.',
                'The items arrive, and you inspect them.',
                'You request the issue, then confirm you received them.',
            ],
        ],
        [
            'title' => 'My Inventory',
            'text'  => 'The items your department has received.',
            'href'  => route('ccis.inventory.index'),
        ],
        [
            'title' => 'Reports',
            'text'  => 'All your requests. Filter them by date, status or activity, then print.',
            'href'  => route('ccis.reports.index'),
        ],
        ...$closing,
    ] : [
        $welcome,
        [
            'title' => 'Procurement',
            'text'  => 'The PPMP and requests of CCIS arrive here. Approve plans, requests and orders, mark deliveries and issue items. A red number means something is waiting for you.',
            'href'  => route('admin.procurement.index'),
        ],
        [
            'title' => 'Inventory',
            'text'  => 'Add items, update quantities and print the stock card of an item.',
            'href'  => route('admin.inventory.index'),
        ],
        [
            'title' => 'Transactions',
            'text'  => 'Every item that came in or went out, with the document behind it.',
            'href'  => route('admin.transactions.index'),
        ],
        [
            'title' => 'Reports',
            'text'  => 'Filter the inventory or the items you issued, then print or export.',
            'href'  => route('admin.reports.index'),
            'phone' => $phoneMenu,
        ],
        [
            'title' => 'Users',
            'text'  => 'Add accounts, or set a new password when someone forgets theirs.',
            'href'  => route('admin.users.index'),
            'phone' => $phoneMenu,
        ],
        ...$closing,
    ];
@endphp
<link rel="stylesheet" href="{{ versioned_asset('css/tour.css') }}">
<script>window.TOUR = { steps: @json($steps), doneUrl: @json(route('tour.done')) };</script>
<script src="{{ versioned_asset('js/tour.js') }}"></script>
@endif
