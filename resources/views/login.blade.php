<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Supply Office | UA-TLMC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

    <script src="{{ asset('js/browser-check.js') }}"></script>

    <div class="stage">

        {{-- Left: product panel --}}
        <div class="panel-brand">

            <div class="orb orb-1" aria-hidden="true"></div>
            <div class="orb orb-2" aria-hidden="true"></div>
            <div class="dot-grid" aria-hidden="true"></div>

            <div class="brand-row">
                <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique seal">
                <span>University of Antique
                    <small>Supply &amp; Property Office</small>
                </span>
            </div>

            <div class="brand-main">
                <p class="brand-eyebrow">Property &amp; Supply Management System</p>
                <h1 class="brand-heading">Keep every asset <span class="accent">accounted for.</span></h1>
                <p class="brand-copy">
                    One system for inventory, purchase requests, and property records across
                    the Tario-Lim Memorial Campus — built for the people who keep it running.
                </p>

                <ul class="feature-list">
                    <li>
                        <i class="fas fa-boxes-stacked"></i>
                        <div>
                            <strong>Live inventory</strong>
                            Stock levels and item history, always current.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-file-invoice"></i>
                        <div>
                            <strong>Faster approvals</strong>
                            Purchase requests routed and tracked end to end.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-shield-halved"></i>
                        <div>
                            <strong>Audit-ready records</strong>
                            Every transaction logged, nothing lost to paper.
                        </div>
                    </li>
                </ul>
            </div>

            <p class="brand-footer">&copy; {{ date('Y') }} Supply Office &middot; UA&ndash;TLMC</p>
        </div>

        {{-- Right: sign-in panel --}}
        <div class="panel-form">
            <div class="form-shell">

                <p class="form-eyebrow">Sign In</p>
                <h2 class="form-heading">Welcome back</h2>
                <p class="form-sub">Enter your credentials to access the system.</p>

                @if ($errors->any())
                    <div class="alert alert-error">
                        <i class="fas fa-circle-exclamation"></i>
                        <span class="alert-text">{{ $errors->first() }}</span>
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success">
                        <i class="fas fa-circle-check"></i>
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('login.post') }}"
                      id="loginForm"
                      data-lockout="{{ session('lockout_seconds', 0) }}"
                      novalidate>
                    @csrf

                    {{-- Username --}}
                    <div class="form-group" id="usernameGroup">
                        <label for="username">Username</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user input-icon"></i>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                value="{{ old('username') }}"
                                placeholder="Enter your username"
                                autocomplete="username"
                                required
                            >
                            <span class="input-focus-bar"></span>
                        </div>
                        <span class="field-error" id="usernameError"></span>
                    </div>

                    {{-- Password --}}
                    <div class="form-group" id="passwordGroup">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="toggle-pw" id="togglePw" tabindex="-1" aria-label="Show password">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                            <span class="input-focus-bar"></span>
                        </div>
                        <span class="field-error" id="passwordError"></span>
                    </div>

                    <div class="form-meta">
                        <label class="remember-label">
                            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <span class="custom-check"><i class="fas fa-check"></i></span>
                            Keep me signed in
                        </label>
                    </div>

                    <button type="submit" class="btn-login" id="loginBtn">
                        <span class="sheen" aria-hidden="true"></span>
                        <span class="btn-text">Sign In</span>
                        <span class="btn-loader" id="btnLoader">
                            <i class="fas fa-circle-notch fa-spin"></i>
                        </span>
                        <i class="fas fa-arrow-right btn-arrow"></i>
                    </button>

                </form>

                <div class="footer-note">
                    <p class="fn-main">Property &amp; Supply Management System</p>
                    <p class="fn-privacy">
                        By signing in you agree to the processing of your data described in the
                        <a href="{{ route('privacy') }}">Privacy Notice</a>.
                    </p>
                    <p class="fn-sub">&copy; {{ date('Y') }} Supply Office &middot; UA&ndash;TLMC</p>
                </div>

            </div>
        </div>

    </div>

    <script src="{{ asset('js/login.js') }}"></script>
</body>
</html>