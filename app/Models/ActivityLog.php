<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

// Activity log entry.
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'role', 'action', 'status', 'subject',
        'description', 'ip_address', 'user_agent',
    ];

    // Gets the user who did the action.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Saves an activity log entry.
    public static function record(string $action, ?string $description = null, ?string $subject = null,
                                  string $status = 'success', ?User $user = null): self
    {
        $user ??= Auth::user();
        $request = request();

        return static::create([
            'user_id'     => $user?->id,
            'user_name'   => $user?->name,
            'role'        => $user?->role,
            'action'      => Str::limit($action, 120, ''),
            'status'      => $status,
            'subject'     => $subject ? Str::limit($subject, 255, '') : null,
            'description' => $description ? Str::limit($description, 2000) : null,
            'ip_address'  => $request?->ip(),
            'user_agent'  => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
        ]);
    }

    // Plain names of the recorded actions.
    private const LABELS = [
        'login' => 'Signed in',
        'logout' => 'Signed out',
        'sessions.revoke' => 'Signed out other devices',
        'admin.inventory.store' => 'Added inventory item',
        'admin.inventory.update' => 'Updated inventory item',
        'admin.inventory.destroy' => 'Deleted inventory item',
        'admin.transactions.store' => 'Recorded transaction',
        'admin.transactions.destroy' => 'Deleted transaction',
        'admin.settings.update' => 'Changed settings',
        'admin.users.store' => 'Added user',
        'admin.users.update' => 'Updated user',
        'admin.users.reset-password' => 'Reset password',
        'admin.users.destroy' => 'Deleted user',
        'admin.settings.users.store' => 'Added user',
        'admin.settings.users.update' => 'Updated user',
        'admin.settings.users.destroy' => 'Deleted user',
        'admin.profile.update' => 'Updated profile',
        'admin.profile.password.update' => 'Changed password',
        'admin.ppmp.approve' => 'Approved PPMP',
        'admin.ppmp.return' => 'Returned PPMP',
        'admin.po.approve' => 'Approved purchase order',
        'admin.po.reject' => 'Rejected purchase order',
        'admin.po.cost' => 'Changed purchase order cost',
        'admin.po.process' => 'Processed purchase order',
        'admin.po.deliver' => 'Delivered purchase order',
        'admin.po.cancel' => 'Cancelled purchase order',
        'admin.iar.redeliver' => 'Redelivered items',
        'admin.ris.issue' => 'Issued items',
        'admin.ris.deny' => 'Denied requisition',
        'admin.activity-designs.approve' => 'Approved activity design',
        'admin.activity-designs.reject' => 'Rejected activity design',
        'admin.ccis-requests.approve' => 'Approved purchase request',
        'admin.ccis-requests.disapprove' => 'Disapproved purchase request',
        'admin.ccis-requests.mark-delivered' => 'Marked request as delivered',
        'admin.ccis-requests.message' => 'Sent message',
        'ccis.ppmp.store' => 'Started PPMP',
        'ccis.ppmp.update' => 'Updated PPMP',
        'ccis.ppmp.destroy' => 'Deleted PPMP',
        'ccis.ppmp.submit' => 'Submitted PPMP',
        'ccis.ppmp.items.store' => 'Added PPMP item',
        'ccis.ppmp.items.update' => 'Updated PPMP item',
        'ccis.ppmp.items.destroy' => 'Removed PPMP item',
        'ccis.activities.store' => 'Submitted activity design',
        'ccis.activities.attach-pdf' => 'Attached activity design PDF',
        'ccis.requests.store' => 'Submitted purchase request',
        'ccis.requests.agree' => 'Agreed to offer',
        'ccis.requests.disagree' => 'Declined offer',
        'ccis.requests.confirm-received' => 'Confirmed receipt',
        'ccis.requests.message' => 'Sent message',
        'ccis.profile.update' => 'Updated profile',
        'ccis.profile.password.update' => 'Changed password',
        'ccis.procurement.po.store' => 'Submitted purchase order',
        'ccis.procurement.po.update' => 'Updated purchase order',
        'ccis.procurement.iar.accept' => 'Accepted delivery',
        'ccis.procurement.iar.reject' => 'Rejected delivery',
        'ccis.procurement.iar.request-ris' => 'Requested issue of items',
        'ccis.procurement.ris.store' => 'Submitted requisition',
        'ccis.procurement.ris.confirm-received' => 'Confirmed receipt',
    ];

    // Gets the actions whose plain name contains the text.
    public static function actionsNamed(string $text): array
    {
        return array_keys(array_filter(self::LABELS, fn ($label) => Str::contains($label, $text, true)));
    }

    // Turns the action name into a readable label.
    public function getActionLabelAttribute(): string
    {
        if (isset(self::LABELS[$this->action])) {
            return self::LABELS[$this->action];
        }

        $words = Str::of($this->action)
            ->replaceMatches('/^(admin|ccis)\./', '')
            ->replace(['.', '-', '_'], ' ')
            ->explode(' ')
            ->map(fn ($w) => in_array($w, ['po', 'pr', 'iar', 'ris', 'pdf', 'ccis'], true) ? strtoupper($w) : $w);

        return ucfirst($words->implode(' '));
    }

    // Finds the entries containing a text, ignoring upper and lower case.
    public function scopeSearch($query, string $text)
    {
        return $query->where(fn ($q) => $q
            ->whereLike('description', "%$text%")
            ->orWhereLike('subject', "%$text%")
            ->orWhereLike('user_name', "%$text%")
            ->orWhereIn('action', static::actionsNamed($text)));
    }
}
