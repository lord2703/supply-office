<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Activity Design.
class Activity extends Model
{
    public const ALLOWED_ITEM_CATEGORIES = ['Food', 'Tokens', 'Tarpaulins', 'Venue/Accommodation'];

    protected $fillable = [
        'department_id', 'created_by', 'name', 'activity_type', 'activity_date', 'description',
        'status', 'review_remarks', 'reviewed_by', 'reviewed_at',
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

    // Gets the department.
    public function department()   { return $this->belongsTo(Department::class); }
    // Gets the user who made it.
    public function creator()      { return $this->belongsTo(User::class, 'created_by'); }
    // Gets the admin who reviewed it.
    public function reviewer()     { return $this->belongsTo(User::class, 'reviewed_by'); }
    // Gets its Purchase Requests.
    public function itemRequests() { return $this->hasMany(ItemRequest::class); }

    // Checks if it is pending.
    public function isPending()  { return $this->status === 'pending'; }
    // Checks if it is approved.
    public function isApproved() { return $this->status === 'approved'; }
    // Checks if it is rejected.
    public function isRejected() { return $this->status === 'rejected'; }

    // Counts its items.
    public function getTotalItemsAttribute(): int
    {
        return $this->itemRequests()->count();
    }

    // Gets the link to its PDF.
    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? route('activity-designs.attachment', $this) : null;
    }

    // Adds up the unit cost times quantity of its items.
    public function getEstimatedBudgetAttribute(): float
    {
        $items = $this->itemRequests;

        return $items->sum(fn($item) => (float) ($item->unit_cost ?? 0) * $item->quantity_requested);
    }

    // Gets the status label.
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