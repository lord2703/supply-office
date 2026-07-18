<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = [
        'department_id', 'created_by', 'name', 'activity_type', 'activity_date', 'description',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    public function department() { return $this->belongsTo(Department::class); }
    public function creator()    { return $this->belongsTo(User::class, 'created_by'); }
    public function itemRequests() { return $this->hasMany(ItemRequest::class); }

    public function getTotalItemsAttribute(): int
    {
        return $this->itemRequests()->count();
    }
}