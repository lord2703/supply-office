{{-- Layout of the error pages. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>@yield('title') — Supply Office</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --page: #F2F2F7;
            --ink: #000000;
            --ink-3: #6C6C70;
            --fill: rgba(118, 118, 128, 0.12);
            --tint: #C93400;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px 16px;
            background: var(--page);
            color: var(--ink);
            font: 400 17px/1.45 -apple-system, 'SF Pro Text', 'Inter', system-ui, 'Segoe UI', sans-serif;
            letter-spacing: -0.015em;
        }

        .error-card {
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .error-logo {
            width: 76px;
            height: 76px;
            margin-bottom: 18px;
        }

        .error-title {
            margin-bottom: 8px;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .error-message {
            color: var(--ink-3);
        }

        .error-actions {
            display: grid;
            gap: 10px;
            margin: 28px 0 22px;
        }

        .error-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 50px;
            border: 0;
            border-radius: 14px;
            background: var(--fill);
            color: var(--tint);
            font: inherit;
            font-weight: 500;
            letter-spacing: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .error-btn.primary {
            background: #C93400;
            color: #FFFFFF;
            font-weight: 600;
        }

        .error-btn:focus-visible {
            outline: 3px solid var(--tint);
            outline-offset: 2px;
        }

        .error-code {
            font-size: 14px;
            color: var(--ink-3);
        }
    </style>
</head>
<body>
    <main class="error-card" role="main">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="error-logo">
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-message">@yield('message')</p>
        <div class="error-actions">
            <a href="{{ url('/') }}" class="error-btn primary">Go to the home page</a>
            <button type="button" class="error-btn" onclick="history.back()">Go back</button>
        </div>
        <p class="error-code">Error @yield('code')</p>
    </main>
</body>
</html>
