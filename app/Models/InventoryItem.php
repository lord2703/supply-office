<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Supply Office inventory item.
class InventoryItem extends Model
{
    protected $fillable = [
        'name', 'category', 'unit',
        'quantity', 'reorder_level',
        'description', 'created_by',
        'unit_price',
    ];

    // Gets its transactions.
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // Gets the user who added it.
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Gets the stock status.
    public function getStatusAttribute(): string
    {
        if ($this->quantity == 0)                    return 'Out of Stock';
        if ($this->quantity <= $this->reorder_level) return 'Low Stock';
        return 'In Stock';
    }

    // Gets the CSS class of the stock status.
    public function getStatusClassAttribute(): string
    {
        return match($this->status) {
            'Out of Stock' => 'out',
            'Low Stock'    => 'low',
            default        => 'in',
        };
    }
}