<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'name', 'category', 'unit',
        'quantity', 'reorder_level',
        'description', 'created_by',
        // Supply Office's standard unit price (Inventory → Add/Edit item).
        // Used as the starting estimate when CCIS submits a Purchase Request.
        'unit_price',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusAttribute(): string
    {
        if ($this->quantity == 0)                    return 'Out of Stock';
        if ($this->quantity <= $this->reorder_level) return 'Low Stock';
        return 'In Stock';
    }

    public function getStatusClassAttribute(): string
    {
        return match($this->status) {
            'Out of Stock' => 'out',
            'Low Stock'    => 'low',
            default        => 'in',
        };
    }
}