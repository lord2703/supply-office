<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The breached-password check waits at most 5 seconds for the
        // haveibeenpwned.com service; if it can't be reached the password is allowed.
        $this->app->extend(UncompromisedVerifier::class,
            fn ($verifier, $app) => new NotPwnedVerifier($app[HttpFactory::class], 5));
    }

    public function boot(): void
    {
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Rules for every new password: 8+ characters with letters and numbers,
        // and not one found in known data breaches (only a partial hash is sent).
        Password::defaults(fn () => Password::min(8)->letters()->numbers()->uncompromised());

        // Makes the Admin → Settings values available to every view as $appSettings.
        View::composer('*', fn ($view) => $view->with('appSettings', Setting::values()));

        $this->configureRateLimiting();
    }

    /**
     * Request limits, used as throttle:<name> on the routes.
     *   login   — login form posts per IP (on top of the escalating lockout)
     *   app     — every signed-in request: page loads/polling and actions
     *   chat    — chat messages
     *   uploads — Activity Design PDF uploads
     */
    private function configureRateLimiting(): void
    {
        // Per IP, and per username so a faked IP can't keep guessing one account.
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

    /** Response when a limit is hit: JSON for scripts, a flash message for forms. */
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
