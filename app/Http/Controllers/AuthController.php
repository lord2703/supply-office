<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use App\Models\ActivityLog;
use App\Models\LoginAttempt;
use App\Models\Notification;
use App\Models\User;

// Sign in and sign out.
class AuthController extends Controller
{
    private const FIRST_LOCK_AT = 5;

    private const LOCK_EVERY = 3;

    private const BASE_LOCK_SECONDS = 30;

    private const MAX_LOCK_SECONDS = 900;

    private const COUNTER_TTL_MINUTES = 60;

    // Shows the login page.
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }
        return view('login');
    }

    // Signs a user in.
    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'min:6'],
        ], [
            'username.required' => 'Username is required.',
            'password.required' => 'Password is required.',
            'password.min'      => 'Password must be at least 6 characters.',
        ]);

        $key = $this->throttleKey($request);

        $state = $this->getState($key);

        if ($state['locked_until'] > time()) {
            return $this->lockedResponse($request, $state['locked_until'] - time());
        }

        $user = User::where('name', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $lockedNow = $this->recordFailure($request, $key, $state, $user);

            $this->logAttempt($request, $user, successful: false, lockedOut: $lockedNow);

            $fresh = $this->getState($key);
            if ($fresh['locked_until'] > time()) {
                return $this->lockedResponse($request, $fresh['locked_until'] - time());
            }

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'These credentials do not match our records.']);
        }

        if ($user->status === 'inactive') {
            $this->logAttempt($request, $user, successful: false, lockedOut: false);

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Your account has been deactivated. Contact the administrator.']);
        }

        Cache::forget($key);

        $this->logAttempt($request, $user, successful: true, lockedOut: false);

        $request->session()->forget('password_hash_' . Auth::getDefaultDriver());
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        ActivityLog::record('login', 'Signed in.');

        return $this->redirectByRole($user->role)->with('signed_in', true);
    }

    // Signs the user out.
    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLog::record('logout', 'Signed out.');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'You have been logged out successfully.');
    }

    // Gets the lockout key for the visitor's IP address.
    private function throttleKey(Request $request): string
    {
        return 'login-ip:' . sha1($request->ip());
    }

    // Gets the failed attempt count and the lockout time.
    private function getState(string $key): array
    {
        $raw = Cache::get($key);

        if (!is_array($raw)) {
            return ['fails' => 0, 'locked_until' => 0];
        }

        return [
            'fails'        => (int) ($raw['fails'] ?? 0),
            'locked_until' => is_numeric($raw['locked_until'] ?? null) ? (int) $raw['locked_until'] : 0,
        ];
    }

    // Counts a failed sign-in and sets a lockout when needed.
    private function recordFailure(Request $request, string $key, array $state, ?User $user): bool
    {
        $state['fails']++;
        $lockedNow = false;

        $overFirst = $state['fails'] - self::FIRST_LOCK_AT;
        if ($overFirst >= 0 && $overFirst % self::LOCK_EVERY === 0) {
            $step    = intdiv($overFirst, self::LOCK_EVERY);
            $seconds = min(self::BASE_LOCK_SECONDS * (2 ** $step), self::MAX_LOCK_SECONDS);
            $state['locked_until'] = time() + $seconds;
            $lockedNow = true;

            $this->sendLockoutNotifications($request, $user, $state['fails'], $seconds);
        }

        Cache::put($key, $state, now()->addMinutes(self::COUNTER_TTL_MINUTES));

        return $lockedNow;
    }

    // Notifies the admins and the user about a lockout.
    private function sendLockoutNotifications(Request $request, ?User $user, int $fails, int $seconds): void
    {
        $username = $request->input('username');
        $ip       = $request->ip();
        $wait     = $seconds >= 60 ? round($seconds / 60) . ' minute(s)' : $seconds . ' seconds';

        Notification::notifyAdmins(
            'security_alert',
            'Login lockout triggered',
            "{$fails} failed login attempts from IP {$ip} (most recent username tried: \"{$username}\"). Locked out for {$wait}.",
        );

        if ($user && $user->role !== 'admin') {
            Notification::notifyUser(
                $user->id,
                'security_alert',
                'Failed login attempts on your account',
                "There were failed login attempts using your username from IP {$ip}. " .
                "If this wasn't you, please change your password and inform the Supply Office.",
            );
        }
    }

    // Saves a sign-in attempt.
    private function logAttempt(Request $request, ?User $user, bool $successful, bool $lockedOut): void
    {
        LoginAttempt::create([
            'username'   => mb_substr($request->input('username', ''), 0, 255),
            'user_id'    => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'successful' => $successful,
            'locked_out' => $lockedOut,
        ]);
    }

    // Returns the lockout message.
    private function lockedResponse(Request $request, int $seconds)
    {
        $seconds = max(1, $seconds);

        return back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['username' => "Too many login attempts. Please wait {$seconds} seconds before trying again."])
            ->with('lockout_seconds', $seconds);
    }

    // Redirects the user to their dashboard.
    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'ccis'  => redirect()->route('ccis.dashboard'),
            default => redirect()->route('login'),
        };
    }
}