<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Replaces: app/Models/Activity.php

class Activity extends Model
{
    /**
     * Per the University's PPMP guide ("Budgeting for Activities"):
     * "When budgeting for activities, only food, tokens, tarpaulins, and
     * venue/accommodation should be considered." Item requests attached to
     * an Activity Design are restricted to these categories.
     */
    public const ALLOWED_ITEM_CATEGORIES = ['Food', 'Tokens', 'Tarpaulins', 'Venue/Accommodation'];

    protected $fillable = [
        'department_id', 'created_by', 'name', 'activity_type', 'activity_date', 'description',
        'status', 'review_remarks', 'reviewed_by', 'reviewed_at',
        // ── Activity Design is now a required PDF attachment prepared in
        // the department's own existing format, rather than a form filled
        // out in the system. The PPMP procurement fields below are kept in
        // the database for backward compatibility with older records, but
        // are no longer written to by the current UI. ──
        'attachment_path', 'attachment_original_name',
        'object_of_expenditure', 'mode_of_procurement', 'pre_procurement_conference',
        'procurement_start', 'procurement_end', 'expected_delivery',
        'source_of_funds', 'budget_code',
    ];

    protected $casts = [
        'activity_date'     => 'date',
        'reviewed_at'       => 'datetime',
        'procurement_start' => 'date',
        'procurement_end'   => 'date',
        'expected_delivery' => 'date',
    ];

    public function department()   { return $this->belongsTo(Department::class); }
    public function creator()      { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer()     { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function itemRequests() { return $this->hasMany(ItemRequest::class); }

    public function isPending()  { return $this->status === 'pending'; }
    public function isApproved() { return $this->status === 'approved'; }
    public function isRejected() { return $this->status === 'rejected'; }

    public function getTotalItemsAttribute(): int
    {
        return $this->itemRequests()->count();
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? asset('storage/' . $this->attachment_path) : null;
    }

    /**
     * Mirrors the PPMP Excel's "Total Budget" — the sum of each line item's
     * Unit Cost × Qty across every item request attached to this activity.
     * Kept for backward compatibility with any pre-PDF-attachment records
     * that still have priced items; new Activity Designs have no items of
     * their own (items are requested separately via Purchase Request).
     */
    public function getEstimatedBudgetAttribute(): float
    {
        /** @var \Illuminate\Support\Collection<int, \App\Models\ItemRequest> $items */
        $items = $this->itemRequests;

        return $items->sum(fn($item) => (float) ($item->unit_cost ?? 0) * $item->quantity_requested);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending'  => 'Pending Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default    => ucfirst($this->status),
        };
    }
}