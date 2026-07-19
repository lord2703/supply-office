<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use App\Models\LoginAttempt;
use App\Models\Notification;
use App\Models\User;

class AuthController extends Controller
{
    /** Failures allowed before the first lockout. */
    private const FIRST_LOCK_AT = 5;

    /** Extra failures between each subsequent lockout. */
    private const LOCK_EVERY = 3;

    /** First lockout duration (seconds). Doubles each escalation. */
    private const BASE_LOCK_SECONDS = 30;

    /** Maximum lockout duration (seconds) — 15 minutes. */
    private const MAX_LOCK_SECONDS = 900;

    /** How long the failure counter is remembered (minutes). */
    private const COUNTER_TTL_MINUTES = 60;

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }
        return view('login');
    }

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

        // SECURITY: keyed by IP ONLY — not username. If it were
        // username+IP, an attacker could rotate through usernames
        // (admin, ccis, test, ...) and never trip the counter, since
        // each username would start its own count from zero. Keying
        // by IP alone means it doesn't matter WHO they claim to be —
        // the same attacker on the same connection gets locked out.
        $key = $this->throttleKey($request);

        /* ── 1. Currently locked out? ─────────────────────────── */
        $state = $this->getState($key);

        if ($state['locked_until'] > time()) {
            return $this->lockedResponse($request, $state['locked_until'] - time());
        }

        /* ── 2. Check credentials ─────────────────────────────── */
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

        /* ── 3. Success — clear this IP's counter, log in ──────── */
        Cache::forget($key);

        $this->logAttempt($request, $user, successful: true, lockedOut: false);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectByRole($user->role);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'You have been logged out successfully.');
    }

    /* ══════════════════════════════════════════════════════════
       Throttling helpers — all keyed by IP address alone
    ══════════════════════════════════════════════════════════ */

    private function throttleKey(Request $request): string
    {
        return 'login-ip:' . sha1($request->ip());
    }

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

    /**
     * Count a failed attempt from this IP and, when a threshold is
     * crossed, set an escalating lockout:
     *   5 fails  → 30s
     *   8 fails  → 60s
     *   11 fails → 120s
     *   14 fails → 240s ... capped at 15 minutes.
     *
     * Returns true if THIS failure triggered a new lockout.
     */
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

    /**
     * Alert all active admins that an IP got locked out, and also
     * alert the specific account being targeted (if the attempted
     * username matched a real, non-admin user).
     */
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

    /** Write one row to the login_attempts audit table. */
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

    private function lockedResponse(Request $request, int $seconds)
    {
        $seconds = max(1, $seconds);

        return back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['username' => "Too many login attempts. Please wait {$seconds} seconds before trying again."])
            ->with('lockout_seconds', $seconds);
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'ccis'  => redirect()->route('ccis.dashboard'),
            default => redirect()->route('login'),
        };
    }
}