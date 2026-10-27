<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

// App setup.
class AppServiceProvider extends ServiceProvider
{
    // Registers services.
    public function register(): void
    {
        require_once app_path('helpers.php');

        $this->app->extend(UncompromisedVerifier::class,
            fn ($verifier, $app) => new NotPwnedVerifier($app[HttpFactory::class], 5));
    }

    // Sets up HTTPS, the password rules, the settings, the page navigation and the rate limits.
    public function boot(): void
    {
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->numbers()->uncompromised());

        View::composer('*', fn ($view) => $view->with('appSettings', Setting::values()));

        Paginator::defaultView('partials.pagination');

        $this->configureRateLimiting();
    }

    // Sets the request limits.
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $tooMany = fn (Request $request, array $headers) =>
                back()->withInput($request->only('username', 'remember'))
                    ->withErrors(['username' => 'Too many login attempts. Please wait a minute and try again.'])
                    ->withHeaders($headers);

            return [
                Limit::perMinute(10)->by('login-ip|' . $request->ip())->response($tooMany),
                Limit::perMinute(10)->by('login-user|' . mb_strtolower((string) $request->input('username')))->response($tooMany),
            ];
        });

        RateLimiter::for('app', function (Request $request) {
            $who = $request->user()?->id ?: $request->ip();

            return $request->isMethod('GET')
                ? Limit::perMinute(300)->by('read|' . $who)->response($this->tooManyRequests(...))
                : Limit::perMinute(60)->by('write|' . $who)->response($this->tooManyRequests(...));
        });

        RateLimiter::for('chat', fn (Request $request) =>
            Limit::perMinute(20)->by('chat|' . ($request->user()?->id ?: $request->ip()))
                ->response($this->tooManyRequests(...)));

        RateLimiter::for('uploads', fn (Request $request) =>
            Limit::perMinute(10)->by('uploads|' . ($request->user()?->id ?: $request->ip()))
                ->response($this->tooManyRequests(...)));
    }

    // Returns the response when a limit is reached.
    private function tooManyRequests(Request $request, array $headers)
    {
        $message = 'Too many requests. Please wait a moment and try again.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }
        if ($request->isMethod('GET')) {
            return response($message, 429, $headers);
        }

        return back()->withInput()->with('error', $message)->withHeaders($headers);
    }
}
