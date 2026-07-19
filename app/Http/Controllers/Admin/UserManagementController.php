<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.settings.index');
    }

    public function create()
    {
        return redirect()->route('admin.settings.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255|unique:users,name',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('admin.settings.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        return redirect()->route('admin.settings.index');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:255|unique:users,name,' . $user->id,
            'email'  => 'required|email|unique:users,email,' . $user->id,
            'role'   => 'required|in:admin,ccis',
            'status' => 'required|in:active,inactive',
        ]);

        /* ── Guard 1: you can't demote or deactivate yourself ──
           Otherwise an admin can lock themselves out mid-session. */
        if (Auth::id() === $user->id) {
            if ($data['role'] !== $user->role) {
                return back()->withErrors(['error' => 'You cannot change your own role.']);
            }
            if ($data['status'] !== $user->status) {
                return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
            }
        }

        /* ── Guard 2: never demote/deactivate the last admin ──
           If this user is currently the only active admin, and the
           update would remove their admin power, block it. Otherwise
           nobody can manage the system anymore. */
        $losingAdminPower = $user->role === 'admin'
            && ($data['role'] !== 'admin' || $data['status'] !== 'active');

        if ($losingAdminPower && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before changing it.',
            ]);
        }

        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.settings.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if (Auth::id() === $user->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        /* ── Guard: never delete the last active admin ── */
        if ($user->role === 'admin' && $user->status === 'active' && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before deleting it.',
            ]);
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    /** True if no OTHER active admin exists besides this user. */
    private function isLastActiveAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('status', 'active')
            ->where('id', '!=', $user->id)
            ->exists();
    }
}