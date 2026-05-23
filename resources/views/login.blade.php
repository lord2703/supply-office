<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Supply Office | UA-TLMC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

    <canvas id="bg-canvas"></canvas>
    <div class="overlay"></div>

    <div class="login-wrapper">
        <div class="login-card">

            {{-- Brand --}}
            <div class="brand">
                <div class="brand-icon">
                    <img src="{{ asset('images/ua-logo.png') }}" alt="UA Logo">
                </div>
                <div class="brand-text">
                    <span class="brand-title">Supply Office</span>
                    <span class="brand-sub">University of Antique · TLMC</span>
                </div>
            </div>

            <div class="divider"></div>

            <h2 class="card-heading">Welcome back</h2>
            <p class="card-sub">Sign in to your account to continue</p>

            @if ($errors->any())
                <div class="alert alert-error">
                    <i class="fas fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success">
                    <i class="fas fa-circle-check"></i>
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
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
                        <button type="button" class="toggle-pw" id="togglePw" tabindex="-1">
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
                        Remember me
                    </label>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span class="btn-text">Sign In</span>
                    <span class="btn-loader" id="btnLoader">
                        <i class="fas fa-circle-notch fa-spin"></i>
                    </span>
                    <i class="fas fa-arrow-right btn-arrow"></i>
                </button>

            </form>

            <p class="footer-note">
                &copy; {{ date('Y') }} Supply Office &mdash; UA-TLMC. All rights reserved.
            </p>

        </div>
    </div>

    <script src="{{ asset('js/login.js') }}"></script>
</body>
</html>