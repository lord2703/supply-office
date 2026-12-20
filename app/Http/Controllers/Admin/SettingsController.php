<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\PrintForm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// System settings page.
class SettingsController extends Controller
{
    // Shows the settings page.
    public function index()
    {
        $settings = Setting::values();

        return view('admin.settings', compact('settings'));
    }

    // Saves the system settings.
    public function update(Request $request)
    {
        [, $min, $max] = PrintForm::UNITS[$request->input('paper_unit') === 'mm' ? 'mm' : 'in'];
        $side = ['exclude_unless:paper_size,custom', 'required', 'numeric', "between:$min,$max"];

        $data = $request->validate([
            'system_name'         => 'required|string|max:60',
            'institution'         => 'required|string|max:255',
            'low_stock_threshold' => 'required|integer|min:1|max:100000',
            'per_page'            => 'required|integer|in:10,15,20,25,50',

            'paper_size'             => ['sometimes', 'required', Rule::in([...array_keys(PrintForm::PAPERS), 'custom'])],
            'paper_width'            => $side,
            'paper_height'           => $side,
            'paper_unit'             => ['exclude_unless:paper_size,custom', 'required', Rule::in(array_keys(PrintForm::UNITS))],
            'campus_director'        => 'nullable|string|max:100',
            'campus_director_title'  => 'nullable|string|max:100',
            'supply_custodian'       => 'nullable|string|max:100',
            'supply_custodian_title' => 'nullable|string|max:100',
            'chief_accountant'       => 'nullable|string|max:100',
        ]);

        Setting::saveMany($data);

        return back()->with('success', 'Settings saved successfully.');
    }
}
