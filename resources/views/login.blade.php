<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Sign in — Supply Office | UA-TLMC</title>
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/login.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

    <script src="{{ versioned_asset('js/browser-check.js') }}"></script>

    <main class="signin">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique seal" class="signin-seal">
        <h1>Supply Office</h1>
        <p class="signin-place">University of Antique<br>Tario-Lim Memorial Campus</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <span class="alert-text">{{ $errors->first() }}</span>
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST"
              action="{{ route('login.post') }}"
              id="loginForm"
              data-lockout="{{ session('lockout_seconds', 0) }}"
              novalidate>
            @csrf

            <div class="field-list">
                <div class="form-group" id="usernameGroup">
                    <div class="input-wrapper">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                               placeholder="Required" autocomplete="username" autocapitalize="none" spellcheck="false"
                               aria-describedby="usernameError" required>
                    </div>
                    <span class="field-error" id="usernameError" role="alert"></span>
                </div>

                <div class="form-group" id="passwordGroup">
                    <div class="input-wrapper">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password"
                               placeholder="Required" autocomplete="current-password"
                               aria-describedby="passwordError" required>
                        <button type="button" class="toggle-pw" id="togglePw" aria-label="Show password">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                    <span class="field-error" id="passwordError" role="alert"></span>
                </div>
            </div>

            <label class="remember-row" for="remember">
                Keep me signed in
                <input type="checkbox" role="switch" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            </label>

            <button type="submit" class="btn-login" id="loginBtn">
                <span class="btn-text">Sign In</span>
                <span class="btn-loader" id="btnLoader"><i class="fas fa-circle-notch fa-spin"></i></span>
            </button>
        </form>

        <p class="signin-note">
            By signing in you agree to the <a href="{{ route('privacy') }}">Privacy Notice</a>.
        </p>
    </main>

    <script src="{{ versioned_asset('js/login.js') }}"></script>
</body>
</html>
