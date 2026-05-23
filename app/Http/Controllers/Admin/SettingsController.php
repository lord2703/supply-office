<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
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
        $items    = collect();

        // Only load items if the unit_price column exists (migration has run)
        try {
            $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        } catch (\Exception $e) {
            // Migration not yet run — items stays as empty collection
        }

        return view('admin.settings', compact('settings', 'users', 'items'));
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

    // ── Update prices for all inventory items ─────────
    public function updatePrices(Request $request)
    {
        $request->validate([
            'prices'   => 'required|array',
            'prices.*' => 'nullable|numeric|min:0',
        ]);

        foreach ($request->prices as $itemId => $price) {
            InventoryItem::where('id', $itemId)->update([
                'unit_price' => $price ?? 0,
            ]);
        }

        return back()->with('price_success', 'Item prices updated successfully.');
    }
}