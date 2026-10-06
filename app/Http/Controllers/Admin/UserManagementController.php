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
use Illuminate\Validation\Rules\Password;

// Create, update and delete user accounts (shown on the Settings page).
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
            'password' => ['required', 'confirmed', Password::defaults()],
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('admin.settings.index')
            ->with('success', "User \"{$data['name']}\" created (role: {$data['role']}, status: {$data['status']}).");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255|unique:users,name,' . $user->id,
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        // An admin can't change their own role or deactivate themselves.
        if ($this->isSelf($user)) {
            if ($data['role'] !== $user->role) {
                return back()->withErrors(['error' => 'You cannot change your own role.']);
            }
            if ($data['status'] !== $user->status) {
                return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
            }
        }

        // The last active admin can't be demoted or deactivated.
        $losingAdminPower = $user->role === 'admin'
            && ($data['role'] !== 'admin' || $data['status'] !== 'active');

        if ($losingAdminPower && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before changing it.',
            ]);
        }

        $changes = $this->describeChanges($user, $data);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        // Changing the password signs the user out of their other sessions
        // (AuthenticateSession). If admins change their own, keep this session.
        if ($this->isSelf($user)) {
            Auth::setUser($user);
        }

        // The message is shown to the admin and recorded in the Activity Log.
        return redirect()->route('admin.settings.index')->with('success', $changes
            ? "User \"{$user->name}\" updated: " . implode('; ', $changes) . '.'
            : 'User updated successfully (no changes).');
    }

    /** What an update changes, e.g. ["role: ccis → admin", "password changed"]. */
    private function describeChanges(User $user, array $data): array
    {
        $changes = [];
        foreach (['name', 'email', 'role', 'status'] as $field) {
            if ((string) $user->{$field} !== (string) $data[$field]) {
                $changes[] = "$field: {$user->{$field}} → {$data[$field]}";
            }
        }
        if (!empty($data['password'])) {
            $changes[] = 'password changed';
        }

        return $changes;
    }

    public function destroy(User $user)
    {
        if ($this->isSelf($user)) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // The last active admin can't be deleted.
        if ($user->role === 'admin' && $user->status === 'active' && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before deleting it.',
            ]);
        }

        // Users with purchase requests, messages or activity designs can't be
        // deleted, because the database would delete those records too.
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

        return back()->with('success', "User \"{$user->name}\" ({$user->role}) deleted.");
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
