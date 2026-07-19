<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Replaces: app/Models/Activity.php

class Activity extends Model
{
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