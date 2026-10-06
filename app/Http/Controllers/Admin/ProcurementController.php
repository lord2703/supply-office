<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iar;
use App\Models\PurchaseOrder;
use App\Models\Ris;
use App\Models\Setting;

/**
 * Supply Office Procurement page. Builds the data for each tab; the
 * tabs' actions are in DeptRequestController, ActivityDesignController,
 * PurchaseOrderController, IarController and RisController.
 */
class ProcurementController extends Controller
{
    private const TABS = ['purchase-requests', 'activity-designs', 'purchase-orders', 'inspections', 'requisitions'];

    public function index(string $tab = 'purchase-requests')
    {
        if (!in_array($tab, self::TABS, true)) {
            abort(404);
        }

        $data = match ($tab) {
            'purchase-requests' => DeptRequestController::listingData(),
            'activity-designs'  => ActivityDesignController::listingData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('admin.procurement.procurement', array_merge(['tab' => $tab], $data));
    }

    private function purchaseOrdersData(): array
    {
        $pos        = PurchaseOrder::with(['creator', 'approver', 'itemRequest', 'iar'])->latest()->paginate(Setting::perPage());
        $totalPo    = PurchaseOrder::count();
        $pending    = PurchaseOrder::where('status', 'pending')->count();
        $processing = PurchaseOrder::where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::whereIn('status', ['cancelled', 'rejected'])->count();

        return compact('pos', 'totalPo', 'pending', 'processing', 'delivered', 'cancelled');
    }

    private function inspectionsData(): array
    {
        $iars          = Iar::with(['purchaseOrder', 'inspector'])->latest()->paginate(Setting::perPage());
        $totalIar      = Iar::count();
        $forInspection = Iar::where('status', 'for_inspection')->count();
        $accepted      = Iar::where('status', 'accepted')->count();
        $rejected      = Iar::where('status', 'rejected')->count();

        return compact('iars', 'totalIar', 'forInspection', 'accepted', 'rejected');
    }

    private function requisitionsData(): array
    {
        $ris      = Ris::with(['inventoryItem', 'department', 'requestedBy', 'itemRequest'])->latest()->paginate(Setting::perPage());
        $totalRis = Ris::count();
        $pending  = Ris::where('status', 'pending')->count();
        $issued   = Ris::where('status', 'issued')->count();
        $denied   = Ris::where('status', 'denied')->count();

        return compact('ris', 'totalRis', 'pending', 'issued', 'denied');
    }
}
