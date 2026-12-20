<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Http\Request;

// Shows and exports the activity log.
class ActivityLogController extends Controller
{
    // Shows the activity log page.
    public function index(Request $request)
    {
        return view('admin.activity-log', [
            'logs'    => $this->filtered($request)->paginate(Setting::perPage())->withQueryString(),
            'users'   => User::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['user_id', 'status', 'date_from', 'date_to', 'q']),
        ]);
    }

    // Downloads the filtered activity log as a CSV file.
    public function export(Request $request)
    {
        return CsvExport::download('activity_log_',
            ['Date', 'Time', 'User', 'Role', 'Action', 'Record', 'Result', 'Details', 'IP Address'],
            $this->filtered($request)->get()->map(fn (ActivityLog $log) => [
                $log->created_at?->format('m/d/Y'),
                $log->created_at?->format('h:i:s A'),
                $log->user?->name ?? $log->user_name ?? '—',
                $log->role ?? '—',
                $log->action_label,
                $log->subject ?? '—',
                $log->status === 'success' ? 'Done' : 'Refused',
                $log->description ?? '',
                $log->ip_address ?? '—',
            ]));
    }

    // Builds the activity log query from the filters.
    private function filtered(Request $request)
    {
        $request->validate([
            'user_id'   => 'nullable|integer',
            'status'    => 'nullable|in:success,refused',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'q'         => 'nullable|string|max:100',
        ]);

        return ActivityLog::with('user')
            ->when($request->input('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('date_from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->input('date_to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->input('q'), fn ($q, $text) => $q->where(fn ($w) => $w
                ->where('description', 'like', "%$text%")
                ->orWhere('subject', 'like', "%$text%")
                ->orWhere('user_name', 'like', "%$text%")
                ->orWhereIn('action', ActivityLog::actionsNamed($text))))
            ->latest('created_at')->latest('id');
    }
}
