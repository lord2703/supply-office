<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Notifications — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/transactions.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/notifications.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Notifications'])
        <div class="page-body" data-live-refresh>

<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-bell"></i>
            <h3>Notifications</h3>
        </div>
        @if($unread > 0)
        <form method="POST" action="{{ route('notifications.markAllRead') }}">
            @csrf
            <button type="submit" class="btn-print"><i class="fas fa-check-double"></i> Mark all read ({{ $unread }})</button>
        </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    @include('partials.notification-list', ['notifications' => $notifications, 'accent' => '#B84F1E'])
</div>

        </div>
    </main>
</div>

</body>
</html>
