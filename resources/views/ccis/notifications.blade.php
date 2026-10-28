<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Notifications — CCIS Portal</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/inventory.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/notifications.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<script src="{{ versioned_asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Notifications'])
        <div class="ccis-page-body" data-live-refresh>

<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title"><i class="fas fa-bell"></i> Notifications</div>
        @if($unread > 0)
        <form method="POST" action="{{ route('notifications.markAllRead') }}">
            @csrf
            <button type="submit" class="notif-page-btn"><i class="fas fa-check-double"></i> Mark all read ({{ $unread }})</button>
        </form>
        @endif
    </div>

    @if(session('success'))
        <div class="notif-page-alert"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    @include('partials.notification-list', ['notifications' => $notifications, 'accent' => '#15803D'])
</div>

        </div>
    </main>
</div>

</body>
</html>
