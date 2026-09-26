<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Iar;
use App\Models\Ris;
use App\Models\InventoryItem;
use Illuminate\Http\Request;

/**
 * Consolidates Purchase Request / Purchase Order / Inspection (IAR) /
 * Requisition (RIS) into one page with tab navigation. Purchase Requests
 * are CCIS's item requests (DeptRequestController).
 *
 * Deliberately does NOT touch PurchaseOrderController,
 * IarController, or RisController — this duplicates just their index()
 * data-fetching (each is a handful of counts + a paginated query) so
 * their store/approve/reject/etc. actions and routes keep working exactly
 * as before, with zero risk of regression from this consolidation.
 */
class ProcurementController extends Controller
{
    private const TABS = ['purchase-requests', 'activity-designs', 'purchase-orders', 'inspections', 'requisitions'];

    public function index(Request $request, string $tab = 'purchase-requests')
    {
        if (!in_array($tab, self::TABS, true)) {
            abort(404);
        }

        $data = match ($tab) {
            // Purchase Requests = CCIS's item requests (DeptRequestController
            // handles their approve/partial/disapprove/deliver/chat actions).
            'purchase-requests' => DeptRequestController::listingData(),
            // Activity Design (PPMP) proposals CCIS files alongside its PRs.
            'activity-designs'  => ActivityDesignController::listingData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('admin.procurement.procurement', array_merge(['tab' => $tab], $data));
    }

    // ── Same data PurchaseOrderController::index() builds ──
    // NOTE: creation is gone here too — CCIS creates POs
    // (Ccis\ProcurementController::storePo).
    private function purchaseOrdersData(): array
    {
        $printPo = null; // print-view stays on the original standalone route

        $pos        = PurchaseOrder::with(['creator', 'approver', 'itemRequest', 'iar'])->latest()->paginate(15);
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
        $ris      = Ris::with(['inventoryItem', 'department', 'requestedBy', 'itemRequest'])->latest()->paginate(15);
        $totalRis = Ris::count();
        $pending  = Ris::where('status', 'pending')->count();
        $issued   = Ris::where('status', 'issued')->count();
        $denied   = Ris::where('status', 'denied')->count();

        return compact('ris', 'totalRis', 'pending', 'issued', 'denied');
    }
}