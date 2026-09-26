<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    private function getSettings(): array
    {
        return Cache::get('system_settings', [
            'system_name'         => 'Supply Office',
            'institution'         => 'University of Antique – TLMC',
            'low_stock_threshold' => 10,
            'per_page'            => 15,
        ]);
    }

    public function index()
    {
        $settings = $this->getSettings();
        $users    = User::orderBy('name')->get();

        // Item prices moved to Inventory (InventoryController store/update).
        return view('admin.settings', compact('settings', 'users'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'system_name'         => 'required|string|max:255',
            'institution'         => 'required|string|max:255',
            'low_stock_threshold' => 'required|integer|min:1',
            'per_page'            => 'required|integer|in:10,15,20,25,50',
        ]);

        Cache::put('system_settings', $data, now()->addYears(10));
        return back()->with('success', 'Settings saved successfully.');
    }
}