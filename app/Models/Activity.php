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
    ];

    protected $casts = [
        'activity_date' => 'date',
        'reviewed_at'   => 'datetime',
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