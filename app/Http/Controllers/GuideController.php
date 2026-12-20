<?php

namespace App\Http\Controllers;

use App\Support\UserGuide;
use Illuminate\Support\Facades\Auth;

// User guide and first-time tour of both portals.
class GuideController extends Controller
{
    // Shows the user guide.
    public function index()
    {
        $role = Auth::user()->isCcis() ? 'ccis' : 'admin';

        return view("$role.guide", ['guide' => UserGuide::for($role)]);
    }

    // Remembers that the account saw the tour, so it doesn't open by itself again.
    public function tourDone()
    {
        Auth::user()->forceFill(['tour_seen_at' => now()])->save();

        return response()->noContent();
    }
}
