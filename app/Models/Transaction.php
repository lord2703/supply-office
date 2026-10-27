<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

// Stock movement: a stock-in or stock-out of an inventory item.
class Transaction extends Model
{
    public const SOURCES = [
        'manual'     => 'Stock-out',
        'ris'        => 'RIS issued',
        'legacy'     => 'Request delivered',
        'iar'        => 'Delivery accepted',
        'initial'    => 'Beginning balance',
        'adjustment' => 'Adjustment',
    ];

    // Reasons an admin can give when changing an item's quantity.
    public const ADJUSTMENT_REASONS = [
        'Physical count correction',
        'Damaged',
        'Lost or missing',
        'Expired',
        'Returned to stock',
        'Encoding error',
        'Other',
    ];

    protected $fillable = [
        'inventory_item_id', 'department_id',
        'processed_by', 'quantity',
        'recipient', 'remarks', 'type', 'source', 'reference',
    ];

    // Records a stock movement for an item whose quantity was just changed.
    public static function record(InventoryItem $item, string $type, int $quantity, string $source, array $extra = []): self
    {
        return static::create([
            'inventory_item_id' => $item->id,
            'processed_by'      => Auth::id(),
            'quantity'          => $quantity,
            'type'              => $type,
            'source'            => $source,
        ] + $extra);
    }

    // Gets the inventory item.
    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    // Gets the department.
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // Gets the user who recorded it.
    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Filters the items issued out (manual stock-outs and issued requisitions), without adjustments.
    public function scopeIssued($query)
    {
        return $query->where('type', 'stock_out')->whereIn('source', ['manual', 'ris', 'legacy']);
    }

    // Gets the transaction number.
    public function getTxnNoAttribute(): string
    {
        return 'TXN-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    // Gets where the movement came from.
    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? ucfirst((string) $this->source);
    }

    // Checks if it adds stock.
    public function isStockIn(): bool
    {
        return $this->type === 'stock_in';
    }

    // Gets the link and label of the document behind the movement: the RIS or IAR, or else the item's stock card.
    public function document(): ?array
    {
        if ($this->source === 'ris' && preg_match('/^RIS-0*(\d+)$/', (string) $this->reference, $m)) {
            return ['url' => route('admin.ris.print', (int) $m[1]), 'label' => 'Open RIS', 'icon' => 'fa-file-lines'];
        }
        if ($this->source === 'iar' && preg_match('/^IAR-0*(\d+)$/', (string) $this->reference, $m)) {
            return ['url' => route('admin.iar.print', (int) $m[1]), 'label' => 'Open IAR', 'icon' => 'fa-file-circle-check'];
        }
        if ($this->inventory_item_id) {
            return ['url' => route('admin.inventory.stock-card', $this->inventory_item_id), 'label' => 'Stock card', 'icon' => 'fa-clipboard-list'];
        }

        return null;
    }

    // Checks if it was recorded by the system and not typed in as a manual stock-out.
    public function isAutomatic(): bool
    {
        return $this->source !== 'manual';
    }
}
