{{-- Shared layout for the error pages. Standalone: no database or login needed. --}}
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

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: #F4F0E8;
            color: #221D15;
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        .error-card {
            width: 100%;
            max-width: 460px;
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(80, 55, 30, 0.10);
            padding: 36px 32px;
            text-align: center;
        }

        .error-logo {
            width: 64px;
            height: 64px;
            margin-bottom: 18px;
        }

        .error-code {
            font-size: 44px;
            font-weight: 800;
            color: #B84F1E;
            line-height: 1;
        }

        .error-title {
            margin: 10px 0 8px;
            font-size: 20px;
            font-weight: 700;
        }

        .error-message {
            font-size: 14.5px;
            line-height: 1.6;
            color: #57524A;
        }

        .error-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .error-btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: 1.5px solid #B84F1E;
            color: #B84F1E;
            background: #FFFFFF;
            cursor: pointer;
            font-family: inherit;
        }

        .error-btn.primary {
            background: #B84F1E;
            color: #FFFFFF;
        }

        .error-btn:focus-visible {
            outline: 3px solid rgba(217, 98, 43, 0.4);
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <main class="error-card" role="main">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="error-logo">
        <div class="error-code">@yield('code')</div>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-message">@yield('message')</p>
        <div class="error-actions">
            <a href="{{ url('/') }}" class="error-btn primary">Go to the home page</a>
            <button type="button" class="error-btn" onclick="history.back()">Go back</button>
        </div>
    </main>
</body>
</html>
