<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ItemRequest;
use App\Models\RequestMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// Users are managed on the Settings page (SettingsController::index).
class UserManagementController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.settings.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255|unique:users,name',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('admin.settings.index')->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255|unique:users,name,' . $user->id,
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
            'password' => 'nullable|min:8|confirmed',
        ]);

        /* ── Guard 1: you can't demote or deactivate yourself ──
           Otherwise an admin can lock themselves out mid-session. */
        if ($this->isSelf($user)) {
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

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.settings.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($this->isSelf($user)) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        /* ── Guard: never delete the last active admin ── */
        if ($user->role === 'admin' && $user->status === 'active' && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before deleting it.',
            ]);
        }

        /* ── Guard: keep users who have records ──
           The database cascades a user's delete to their Purchase Requests,
           chat messages and Activity Designs. Deactivating keeps the history. */
        $hasRecords = ItemRequest::where('requester_id', $user->id)->exists()
            || Activity::where('created_by', $user->id)->exists()
            || RequestMessage::where('sender_id', $user->id)->exists();

        if ($hasRecords) {
            return back()->withErrors([
                'error' => '"' . $user->name . '" has purchase requests, messages or activity designs, so the account can\'t be deleted. '
                         . 'Set it to Inactive instead — that blocks the login and keeps the records.',
            ]);
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    private function isSelf(User $user): bool
    {
        return (int) Auth::id() === (int) $user->id;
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
