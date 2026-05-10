<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ppmp extends Model
{
    protected $table = 'ppmps';

    protected $fillable = [
        'item_description',
        'category',
        'unit',
        'quantity',
        'estimated_cost',
        'quarter',
        'fiscal_year',
        'remarks',
        'status',
        'pr_generated',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at'  => 'datetime',
        'pr_generated' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function pr()
    {
        return $this->hasOne(PurchaseRequest::class);
    }
}