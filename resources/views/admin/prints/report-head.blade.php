{{-- Header of the printed reports. Needs $title; $period is optional. --}}
<header class="report-head">
    <img src="{{ versioned_asset('images/ua-logo.png') }}" alt="University of Antique logo" class="report-logo">
    <div>
        <p>UNIVERSITY OF ANTIQUE</p>
        <p>Tario-Lim Memorial Campus</p>
        <p>Supply Management Office</p>
        <h1>{{ $title }}</h1>
        @isset($period)<p class="report-period">{{ $period }}</p>@endisset
    </div>
    <img src="{{ versioned_asset('images/iso-badge.png') }}" alt="ISO 9001 registered, UKAS Management Systems" class="report-badge">
</header>
