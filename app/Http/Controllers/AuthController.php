<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // ── Show Login Page ───────────────────────────────
    public function showLogin()
    {
        // Redirect if already logged in
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('login');
    }

    // ── Handle Login ──────────────────────────────────
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'min:6'],
        ], [
            'email.required'    => 'Email address is required.',
            'email.email'       => 'Please enter a valid email address.',
            'password.required' => 'Password is required.',
            'password.min'      => 'Password must be at least 6 characters.',
        ]);

        $remember = $request->boolean('remember');

        // Check if user exists and is active
        $user = \App\Models\User::where('email', $credentials['email'])->first();

        if ($user && $user->status === 'inactive') {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Your account has been deactivated. Contact the administrator.']);
        }

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return $this->redirectByRole(Auth::user()->role);
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => 'These credentials do not match our records.']);
    }

    // ── Logout ────────────────────────────────────────
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out successfully.');
    }

    // ── Redirect Based on Role ────────────────────────
    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'ppmp'  => redirect()->route('admin.ppmp.index'),
            default => redirect()->route('login'),
        };
    }
}