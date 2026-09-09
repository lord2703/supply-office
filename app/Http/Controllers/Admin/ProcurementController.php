<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use App\Models\Iar;
use App\Models\Ris;
use App\Models\InventoryItem;
use Illuminate\Http\Request;

/**
 * Consolidates Purchase Request / Purchase Order / Inspection (IAR) /
 * Requisition (RIS) into one page with tab navigation, replacing 4
 * separate sidebar entries.
 *
 * Deliberately does NOT touch PrController, PurchaseOrderController,
 * IarController, or RisController — this duplicates just their index()
 * data-fetching (each is a handful of counts + a paginated query) so
 * their store/approve/reject/etc. actions and routes keep working exactly
 * as before, with zero risk of regression from this consolidation.
 */
class ProcurementController extends Controller
{
    private const TABS = ['purchase-requests', 'purchase-orders', 'inspections', 'requisitions'];

    public function index(Request $request, string $tab = 'purchase-requests')
    {
        if (!in_array($tab, self::TABS, true)) {
            abort(404);
        }

        $data = match ($tab) {
            'purchase-requests' => $this->purchaseRequestsData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('admin.procurement.procurement', array_merge(['tab' => $tab], $data));
    }

    // ── Same data PrController::index() builds ──
    // NOTE: $items (the create-form catalog picker) is gone — Admin no
    // longer creates PRs, CCIS does (Ccis\ProcurementController::storePr).
    private function purchaseRequestsData(): array
    {
        $prs      = PurchaseRequest::with(['creator', 'approver'])->latest()->paginate(15);
        $totalPr  = PurchaseRequest::count();
        $pending  = PurchaseRequest::where('status', 'pending')->count();
        $approved = PurchaseRequest::where('status', 'approved')->count();
        $rejected = PurchaseRequest::where('status', 'rejected')->count();

        $quarterSummary = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $quarterSummary[$q] = [
                'count' => PurchaseRequest::where('quarter', $q)->count(),
                'cost'  => PurchaseRequest::where('quarter', $q)->sum('estimated_cost'),
            ];
        }

        return compact('prs', 'totalPr', 'pending', 'approved', 'rejected', 'quarterSummary');
    }

    // ── Same data PurchaseOrderController::index() builds ──
    // NOTE: creation is gone here too — CCIS creates POs
    // (Ccis\ProcurementController::storePo).
    private function purchaseOrdersData(): array
    {
        $printPo = null; // print-view stays on the original standalone route

        $pos        = PurchaseOrder::with(['creator', 'approver'])->latest()->paginate(15);
        $totalPo    = PurchaseOrder::count();
        $pending    = PurchaseOrder::where('status', 'pending')->count();
        $processing = PurchaseOrder::where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::whereIn('status', ['cancelled', 'rejected'])->count();

        return compact('pos', 'printPo', 'totalPo', 'pending', 'processing', 'delivered', 'cancelled');
    }

    // ── Same data IarController::index() builds ──
    private function inspectionsData(): array
    {
        $iars          = Iar::with(['purchaseOrder', 'inspector'])->latest()->paginate(15);
        $totalIar      = Iar::count();
        $forInspection = Iar::where('status', 'for_inspection')->count();
        $accepted      = Iar::where('status', 'accepted')->count();
        $rejected      = Iar::where('status', 'rejected')->count();

        return compact('iars', 'totalIar', 'forInspection', 'accepted', 'rejected');
    }

    // ── Same data RisController::index() builds ──
    // NOTE: $items (the create-form catalog picker) is gone — Admin no
    // longer creates RIS, CCIS does (Ccis\ProcurementController::storeRis).
    private function requisitionsData(): array
    {
        $ris      = Ris::with(['inventoryItem', 'department', 'requestedBy'])->latest()->paginate(15);
        $totalRis = Ris::count();
        $pending  = Ris::where('status', 'pending')->count();
        $issued   = Ris::where('status', 'issued')->count();
        $denied   = Ris::where('status', 'denied')->count();

        return compact('ris', 'totalRis', 'pending', 'issued', 'denied');
    }
}