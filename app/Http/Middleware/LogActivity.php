<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records every completed action in the audit trail (activity_logs): any
 * POST/PUT/DELETE by a signed-in user that ends with a success message, or
 * an error message when the action was refused (e.g. "already processed").
 * The message shown to the user becomes the log description.
 */
class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethodSafe() || !$request->user() || !$request->hasSession()) {
            return $response;
        }

        $flashed = (array) $request->session()->get('_flash.new', []);
        $status = match (true) {
            in_array('success', $flashed, true) => 'success',
            in_array('error', $flashed, true)   => 'refused',
            default                             => null,
        };

        if ($status) {
            try {
                ActivityLog::record(
                    $request->route()?->getName() ?? $request->path(),
                    (string) $request->session()->get($status === 'success' ? 'success' : 'error'),
                    $this->subject($request),
                    $status
                );
            } catch (Throwable $e) {
                report($e);   // never block the action itself
            }
        }

        return $response;
    }

    /** The record the action was on, e.g. "PO-0020" or "User: ccis". */
    private function subject(Request $request): ?string
    {
        foreach ($request->route()?->parameters() ?? [] as $value) {
            if (!$value instanceof Model) {
                continue;
            }
            foreach (['pr_no', 'po_no', 'iar_no', 'ris_no', 'txn_no'] as $number) {
                if ($value->hasGetMutator($number)) {
                    return $value->{$number};
                }
            }
            $label = class_basename($value);
            return $value->getAttribute('name') ? "$label: {$value->name}" : "$label #{$value->getKey()}";
        }

        return null;
    }
}
