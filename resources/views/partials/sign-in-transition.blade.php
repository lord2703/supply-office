{{-- Animation shown once, right after a successful sign-in. --}}
@if (session('signed_in'))
<link rel="stylesheet" href="{{ versioned_asset('css/sign-in-transition.css') }}">
<div class="signin-transition signin-{{ $portal }}" id="signinTransition" role="status" aria-live="polite">
    <div class="signin-center">
        <div class="signin-mark">
            <svg class="signin-ring" viewBox="0 0 120 120" aria-hidden="true">
                <circle class="signin-ring-track" cx="60" cy="60" r="56"/>
                <circle class="signin-ring-bar" cx="60" cy="60" r="56"/>
            </svg>
            <div class="signin-disc">
                <img src="{{ asset('images/ua-logo.png') }}" alt="" class="signin-logo">
            </div>
        </div>
        <p class="signin-hello">Welcome back,</p>
        <p class="signin-name">{{ Auth::user()->name }}</p>
        <p class="signin-portal">{{ $portal === 'admin' ? 'Supply Office' : 'CCIS Portal' }}<br>{{ $appSettings['institution'] }}</p>
    </div>
</div>
<script src="{{ versioned_asset('js/sign-in-transition.js') }}"></script>
@endif
