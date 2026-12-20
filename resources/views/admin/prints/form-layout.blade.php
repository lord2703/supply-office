{{-- Page shared by the printed government forms. Needs the sections: title, appendix, heading, form. Optional: landscape, styles. --}}
@php
    $page = \App\Support\PrintForm::page($__env->hasSection('landscape'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/gov-form.css') }}">
    @yield('styles')
    <style>
        @@page { size: {{ $page['width'] }}mm {{ $page['height'] }}mm; margin: 8mm 12mm; }
        :root { --sheet-w: {{ $page['form_width'] }}mm; --sheet-h: {{ $page['form_height'] }}mm; --sheet-zoom: {{ $page['zoom'] }}; }
    </style>
</head>
<body>
    <main class="sheet @yield('sheet-class') {{ \App\Support\PrintForm::isShort() ? 'long' : '' }}">
        <header class="form-head">
            <img src="{{ versioned_asset('images/ua-logo.png') }}" alt="University of Antique logo" class="logo-ua">
            <div class="form-title">@yield('heading')</div>
            <div class="form-corner">
                <span class="appendix">@yield('appendix')</span>
                <img src="{{ versioned_asset('images/iso-badge.png') }}" alt="ISO 9001 registered, UKAS Management Systems" class="logo-iso">
            </div>
        </header>
        @yield('form')
    </main>

    <script>window.onload = () => window.print();</script>
</body>
</html>
