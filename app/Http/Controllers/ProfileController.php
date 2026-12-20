<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// User profile.
class ProfileController extends Controller
{
    // Shows the profile page.
    public function index()
    {
        $user = Auth::user();

        return view($user->isCcis() ? 'ccis.profile' : 'admin.profile', [
            'signIns' => LoginAttempt::where('user_id', $user->id)->latest('id')->limit(6)->get(),
        ]);
    }

    // Updates the name and email.
    public function update(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name'  => 'required|string|max:255|unique:users,name,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        ], ['name.unique' => 'That username is already taken.']);
        $user->update($data);
        return back()->with('success', 'Profile updated successfully.');
    }

    // Changes the password.
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password'      => 'required',
            'password'              => ['required', 'confirmed', Password::defaults()],
            'password_confirmation' => 'required',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Current password is incorrect.'
            ]);
        }

        $user->update(['password' => Hash::make($request->password)]);
        return back()->with('success', 'Password changed successfully. You were signed out on other devices.');
    }
}