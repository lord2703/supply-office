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

// Users page: creates, updates and deletes accounts, and resets passwords.
class UserManagementController extends Controller
{
    // Shows the user accounts.
    public function index()
    {
        return view('admin.users', ['users' => User::orderBy('name')->get()]);
    }

    // Creates a user account.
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

        return redirect()->route('admin.users.index')
            ->with('success', "User \"{$data['name']}\" created (role: {$data['role']}, status: {$data['status']}).");
    }

    // Updates a user account.
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255|unique:users,name,' . $user->id,
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'role'     => 'required|in:admin,ccis',
            'status'   => 'required|in:active,inactive',
        ]);

        if ($this->isSelf($user)) {
            if ($data['role'] !== $user->role) {
                return back()->withErrors(['error' => 'You cannot change your own role.']);
            }
            if ($data['status'] !== $user->status) {
                return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
            }
        }

        $losingAdminPower = $user->role === 'admin'
            && ($data['role'] !== 'admin' || $data['status'] !== 'active');

        if ($losingAdminPower && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before changing it.',
            ]);
        }

        $changes = $this->describeChanges($user, $data);

        $user->update($data);

        if ($this->isSelf($user)) {
            Auth::setUser($user);
        }

        return redirect()->route('admin.users.index')->with('success', $changes
            ? "User \"{$user->name}\" updated: " . implode('; ', $changes) . '.'
            : 'User updated successfully (no changes).');
    }

    // Sets a new password on a user account.
    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);

        if ($this->isSelf($user)) {
            Auth::setUser($user);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Password reset for \"{$user->name}\".");
    }

    // Lists what an update changes on a user account.
    private function describeChanges(User $user, array $data): array
    {
        $changes = [];
        foreach (['name', 'email', 'role', 'status'] as $field) {
            if ((string) $user->{$field} !== (string) $data[$field]) {
                $changes[] = "$field: {$user->{$field}} → {$data[$field]}";
            }
        }

        return $changes;
    }

    // Deletes a user account.
    public function destroy(User $user)
    {
        if ($this->isSelf($user)) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        if ($user->role === 'admin' && $user->status === 'active' && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'error' => 'This is the last active admin account. Create another admin first before deleting it.',
            ]);
        }

        $hasRecords = ItemRequest::where('requester_id', $user->id)->exists()
            || Activity::where('created_by', $user->id)->exists()
            || RequestMessage::where('sender_id', $user->id)->exists();

        if ($hasRecords) {
            return back()->withErrors([
                'error' => '"' . $user->name . '" has purchase requests, messages or activity designs, so the account can\'t be deleted. '
                         . 'Set it to Inactive instead. That blocks the login but keeps the records.',
            ]);
        }

        $user->delete();

        return back()->with('success', "User \"{$user->name}\" ({$user->role}) deleted.");
    }

    // Checks if the account is the signed-in user.
    private function isSelf(User $user): bool
    {
        return (int) Auth::id() === (int) $user->id;
    }

    // Checks if the account is the only active admin.
    private function isLastActiveAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('status', 'active')
            ->where('id', '!=', $user->id)
            ->exists();
    }
}
