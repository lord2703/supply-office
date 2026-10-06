<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

// System settings page.
class SettingsController extends Controller
{
    // Shows the settings page.
    public function index()
    {
        $settings = Setting::values();
        $users    = User::orderBy('name')->get();

        return view('admin.settings', compact('settings', 'users'));
    }

    // Saves the system settings.
    public function update(Request $request)
    {
        $data = $request->validate([
            'system_name'         => 'required|string|max:60',
            'institution'         => 'required|string|max:255',
            'low_stock_threshold' => 'required|integer|min:1|max:100000',
            'per_page'            => 'required|integer|in:10,15,20,25,50',
        ]);

        Setting::saveMany($data);

        return back()->with('success', 'Settings saved successfully.');
    }
}
