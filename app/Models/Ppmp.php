<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Project Procurement Management Plan (PPMP): what a unit plans to buy in a year.
class Ppmp extends Model
{
    public const TYPES = ['indicative' => 'Indicative', 'final' => 'Final'];

    // Statuses in which CCIS can still change it.
    public const EDITABLE = ['draft', 'returned'];

    protected $fillable = [
        'department_id', 'created_by', 'fiscal_year', 'end_user', 'number', 'type',
        'unit_head', 'unit_head_title', 'status',
        'review_remarks', 'reviewed_by', 'submitted_at', 'reviewed_at',
    ];

    protected $casts = [
        'fiscal_year'  => 'integer',
        'number'       => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at'  => 'datetime',
    ];

    // Gets its items.
    public function items()      { return $this->hasMany(PpmpItem::class)->orderBy('id'); }
    // Gets the department.
    public function department() { return $this->belongsTo(Department::class); }
    // Gets the CCIS user who made it.
    public function creator()    { return $this->belongsTo(User::class, 'created_by'); }
    // Gets the admin who reviewed it.
    public function reviewer()   { return $this->belongsTo(User::class, 'reviewed_by'); }

    // Filters the PPMPs that were sent to the Supply Office.
    public function scopeSent($query)
    {
        return $query->where('status', '!=', 'draft');
    }

    // Filters the PPMPs of the same unit and year.
    public function scopeOfUnit($query, int $departmentId, int $year, string $endUser)
    {
        return $query->where('department_id', $departmentId)->where('fiscal_year', $year)->where('end_user', $endUser);
    }

    // Checks if CCIS can change it.
    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE, true);
    }

    // Gets this year's PPMP of a department: the approved one, or else the latest.
    public static function current(int $departmentId): ?self
    {
        return static::where('department_id', $departmentId)->where('fiscal_year', now()->year)
            ->orderByRaw("CASE status WHEN 'approved' THEN 0 ELSE 1 END")->latest('id')->first();
    }

    // Gets its number and year.
    public function getPpmpNoAttribute(): string
    {
        return "PPMP No. {$this->number} (FY {$this->fiscal_year})";
    }

    // Adds up the budget of its items.
    public function getTotalBudgetAttribute(): float
    {
        return (float) $this->items->sum('budget');
    }

    // Gets the status label.
    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'submitted' ? 'For Review' : ucfirst($this->status);
    }
}
