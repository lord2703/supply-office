<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;
use App\Models\ItemRequest;
use App\Models\PurchaseRequest;

class LiveDataController extends Controller
{
    // ── Live inventory snapshot (Supply Office) ───────
    public function inventory()
    {
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();

        return response()->json([
            'items' => $items->map(fn($i) => [
                'id'            => $i->id,
                'name'          => $i->name,
                'category'      => $i->category,
                'unit'          => $i->unit,
                'quantity'      => $i->quantity,
                'reorder_level' => $i->reorder_level,
                'status'        => $i->quantity == 0
                                    ? 'out'
                                    : ($i->quantity <= $i->reorder_level ? 'low' : 'in'),
            ]),
            'summary' => [
                'total'     => $items->count(),
                'in_stock'  => $items->where('quantity', '>', 0)->count(),
                'low_stock' => $items->filter(fn($i) => $i->quantity > 0 && $i->quantity <= $i->reorder_level)->count(),
                'out_stock' => $items->where('quantity', 0)->count(),
            ],
        ]);
    }

    // ── Live transactions (Supply Office) ─────────────
    public function transactions()
    {
        $txns = Transaction::with(['inventoryItem', 'department', 'processor'])
                    ->latest()->limit(50)->get();

        return response()->json([
            'transactions' => $txns->map(fn($t) => [
                'id'         => $t->id,
                'item'       => $t->inventoryItem->name ?? '—',
                'category'   => $t->inventoryItem->category ?? '—',
                'unit'       => $t->inventoryItem->unit ?? '—',
                'quantity'   => $t->quantity,
                'department' => $t->department->name ?? '—',
                'recipient'  => $t->recipient,
                'processor'  => $t->processor->name ?? '—',
                'remarks'    => $t->remarks ?? '—',
                'type'       => $t->type,
                'date'       => $t->created_at->format('M d, Y h:i A'),
                'time_ago'   => $t->created_at->diffForHumans(),
            ]),
            'summary' => [
                'total'       => Transaction::count(),
                'today'       => Transaction::whereDate('created_at', today())->count(),
                'total_issued'=> Transaction::sum('quantity'),
            ],
        ]);
    }

    // ── Live dept requests (PPMP portal) ──────────────
    public function deptRequests()
    {
        $requests = ItemRequest::with(['requester', 'inventoryItem', 'department'])
                        ->latest()->limit(50)->get();

        return response()->json([
            'requests' => $requests->map(fn($r) => [
                'id'                 => $r->id,
                'item_description'   => $r->item_description,
                'quantity_requested' => $r->quantity_requested,
                'quantity_approved'  => $r->quantity_approved,
                'unit'               => $r->unit,
                'status'             => $r->status,
                'requester'          => $r->requester->name ?? '—',
                'department'         => $r->department->name ?? '—',
                'time_ago'           => $r->created_at->diffForHumans(),
            ]),
            'counts' => [
                'total'    => ItemRequest::count(),
                'pending'  => ItemRequest::whereIn('status', ['pending', 'reviewing', 'partial_agreed'])->count(),
                'approved' => ItemRequest::where('status', 'approved')->count(),
                'offered'  => ItemRequest::where('status', 'partial_offered')->count(),
                'closed'   => ItemRequest::whereIn('status', ['disapproved', 'cancelled'])->count(),
            ],
        ]);
    }

    // ── Live purchase requests (Admin + PPMP) ─────────
    public function purchaseRequests()
    {
        $prs = PurchaseRequest::with(['creator', 'approver'])->latest()->limit(50)->get();

        return response()->json([
            'requests' => $prs->map(fn($p) => [
                'id'               => $p->id,
                'label'            => 'PR-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                'item_description' => $p->item_description,
                'quantity'         => $p->quantity,
                'unit'             => $p->unit,
                'status'           => $p->status,
                'quarter'          => $p->quarter,
                'fiscal_year'      => $p->fiscal_year,
                'creator'          => $p->creator->name ?? '—',
                'time_ago'         => $p->created_at->diffForHumans(),
            ]),
            'counts' => [
                'total'    => PurchaseRequest::count(),
                'pending'  => PurchaseRequest::where('status', 'pending')->count(),
                'approved' => PurchaseRequest::where('status', 'approved')->count(),
                'rejected' => PurchaseRequest::where('status', 'rejected')->count(),
            ],
        ]);
    }
}