<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>User Guide — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/profile.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/guide.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
    @include('partials.app-style')
</head>
<body>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'User Guide'])
        <div class="ccis-page-body">

@include('partials.guide', ['portal' => 'ccis.'])

        </div>
    </main>
</div>

<script src="{{ versioned_asset('js/guide.js') }}"></script>
</body>
</html>
