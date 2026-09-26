<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

// Admin Controllers
use App\Http\Controllers\Admin\DashboardController      as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\ProcurementController;
use App\Http\Controllers\Admin\DeptRequestController;
use App\Http\Controllers\Admin\IarController;
use App\Http\Controllers\Admin\RisController;
use App\Http\Controllers\Admin\ActivityDesignController;

// CCIS Controllers
use App\Http\Controllers\Ccis\DashboardController       as CcisDashboard;
use App\Http\Controllers\Ccis\RequestController         as CcisRequestCtrl;
use App\Http\Controllers\Ccis\ReportController          as CcisReport;
use App\Http\Controllers\Ccis\InventoryController       as CcisInventory;
use App\Http\Controllers\Ccis\ProcurementController     as CcisProcurement;

/* ══════════════════════════════════════════════════════
   PUBLIC
══════════════════════════════════════════════════════ */
Route::get('/',        fn() => redirect()->route('login'));
Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->get('/ccis', fn() => redirect()->route('ccis.dashboard'));

/* ══════════════════════════════════════════════════════
   NOTIFICATIONS — shared by admin and ccis alike
   (scoped internally by Auth::id(), not by role)
══════════════════════════════════════════════════════ */
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/fetch',          [NotificationController::class, 'fetch'])->name('fetch');
    Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('markAllRead');
});

/* ══════════════════════════════════════════════════════
   CCIS ONLY
══════════════════════════════════════════════════════ */
Route::middleware(['auth', 'role:ccis'])
    ->prefix('ccis')
    ->name('ccis.')
    ->group(function () {
        Route::get('/dashboard',                [CcisDashboard::class,   'index'])->name('dashboard');
        Route::get('/reports',                  [CcisReport::class,      'index'])->name('reports.index');
        Route::get('/inventory',                [CcisInventory::class,   'index'])->name('inventory.index');

        // Activity Designs — propose for Supply Office review
        Route::post('/activities',              [CcisRequestCtrl::class, 'storeActivity'])->name('activities.store');
        Route::post('/activities/{activity}/attach-pdf', [CcisRequestCtrl::class, 'attachPdf'])->name('activities.attach-pdf');

        // Static routes BEFORE wildcard {req}
        Route::get('/requests/live',            [CcisRequestCtrl::class, 'liveData'])->name('requests.live');
        Route::get('/requests',                 [CcisRequestCtrl::class, 'index'])->name('requests.index');
        Route::post('/requests',                [CcisRequestCtrl::class, 'store'])->name('requests.store');
        Route::post('/requests/{req}/agree',    [CcisRequestCtrl::class, 'agree'])->name('requests.agree');
        Route::post('/requests/{req}/disagree', [CcisRequestCtrl::class, 'disagree'])->name('requests.disagree');
        Route::post('/requests/{req}/confirm-received', [CcisRequestCtrl::class, 'confirmReceived'])->name('requests.confirm-received');
        Route::post('/requests/{req}/message',  [CcisRequestCtrl::class, 'message'])->name('requests.message');
        Route::get('/requests/{req}/messages',  [CcisRequestCtrl::class, 'getMessages'])->name('requests.messages');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Procurement (PR / PO / IAR / RIS) — per the client, this belongs
        // to CCIS end-to-end just like PPMP. CCIS submits the PR (the
        // "Purchase Requests" page, requests.* above), raises a PO for
        // whatever stock couldn't cover, creates RIS, and confirms delivery
        // (which generates the IAR); Admin/Supply Office only views,
        // approves, or rejects each one — see Admin\DeptRequestController,
        // Admin\PurchaseOrderController, Admin\RisController, Admin\IarController.
        // Print routes — static paths BEFORE the {tab?} wildcard
        Route::get('/procurement/po/{po}/print',   [CcisProcurement::class, 'printPo'])->name('procurement.po.print');
        Route::get('/procurement/iar/{iar}/print', [CcisProcurement::class, 'printIar'])->name('procurement.iar.print');
        Route::get('/procurement/ris/{ris}/print', [CcisProcurement::class, 'printRis'])->name('procurement.ris.print');

        Route::get('/procurement/{tab?}',        [CcisProcurement::class, 'index'])->name('procurement.index');
        Route::post('/procurement/po',           [CcisProcurement::class, 'storePo'])->name('procurement.po.store');
        Route::put('/procurement/po/{po}',       [CcisProcurement::class, 'updatePo'])->name('procurement.po.update');
        Route::post('/procurement/po/{po}/generate-iar', [CcisProcurement::class, 'generateIar'])->name('procurement.po.generate-iar');
        Route::post('/procurement/ris',          [CcisProcurement::class, 'storeRis'])->name('procurement.ris.store');
        Route::post('/procurement/iar/{iar}/request-ris',      [CcisProcurement::class, 'requestRisFromIar'])->name('procurement.iar.request-ris');
        Route::post('/procurement/ris/{ris}/confirm-received', [CcisProcurement::class, 'confirmRisReceived'])->name('procurement.ris.confirm-received');
    });

/* ══════════════════════════════════════════════════════
   ADMIN ONLY — now covers Purchase Requests, Purchase Orders,
   IAR/RIS, and Department Requests, formerly split off under a
   separate ppmp role/portal
══════════════════════════════════════════════════════ */
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        // Inventory
        Route::get('/inventory',                  [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory',                 [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{item}',           [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{item}',        [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::get('/inventory/live',              [InventoryController::class, 'liveData'])->name('inventory.live');

        // Transactions
        Route::get('/transactions',               [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions',              [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/print',         [TransactionController::class, 'printView'])->name('transactions.print');
        Route::get('/transactions/export',        [TransactionController::class, 'export'])->name('transactions.export');
        Route::get('/transactions/live',          [TransactionController::class, 'liveData'])->name('transactions.live');
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

        // Reports
        Route::get('/reports/print',              [ReportController::class, 'printView'])->name('reports.print');
        Route::get('/reports/export',             [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports',                    [ReportController::class, 'index'])->name('reports.index');

        // Settings
        Route::get('/settings',                   [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings',                   [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/prices',            [SettingsController::class, 'updatePrices'])->name('settings.prices.update');
        Route::get('/settings/users',             [UserManagementController::class, 'index'])->name('settings.users.index');
        Route::post('/settings/users',            [UserManagementController::class, 'store'])->name('settings.users.store');
        Route::put('/settings/users/{user}',      [UserManagementController::class, 'update'])->name('settings.users.update');
        Route::delete('/settings/users/{user}',   [UserManagementController::class, 'destroy'])->name('settings.users.destroy');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Procurement — consolidated tabbed page (PO/IAR/RIS in one
        // sidebar entry). The individual routes below handle every
        // approve/reject/print action — this only adds the tabbed GET view.
        //
        // Purchase Requests are CCIS's item requests, reviewed on the
        // "Purchase Requests" page (ccis-requests.* routes below). The old
        // standalone PR tab/PrController duplicated that flow and was removed.
        Route::get('/procurement/{tab?}', [ProcurementController::class, 'index'])->name('procurement.index');

        // Purchase Order — creation moved to CCIS (see ccis.procurement.po.store).
        // Admin approves/rejects, then still owns Process → Deliver → Cancel
        // (only Admin knows when the supplier actually ships/arrives).
        // IAR generation also moved to CCIS (see ccis.procurement.po.generate-iar).
        Route::post('/po/{po}/approve', [PurchaseOrderController::class, 'approve'])->name('po.approve');
        Route::post('/po/{po}/reject',  [PurchaseOrderController::class, 'reject'])->name('po.reject');
        Route::get('/po/{po}/print',    [PurchaseOrderController::class, 'printView'])->name('po.print');
        Route::post('/po/{po}/cost',         [PurchaseOrderController::class, 'updateCost'])->name('po.cost');
        Route::post('/po/{po}/process',      [PurchaseOrderController::class, 'process'])->name('po.process');
        Route::post('/po/{po}/deliver',      [PurchaseOrderController::class, 'deliver'])->name('po.deliver');
        Route::post('/po/{po}/cancel',       [PurchaseOrderController::class, 'cancel'])->name('po.cancel');

        // IAR — inspection & acceptance. Generation now triggered by CCIS
        // (see ccis.procurement.po.generate-iar) once they confirm a
        // delivered PO arrived; Admin still does the actual inspection.
        Route::get('/iar/{iar}/print',    [IarController::class, 'printView'])->name('iar.print');
        Route::post('/iar/{iar}/accept',  [IarController::class, 'accept'])->name('iar.accept');
        Route::post('/iar/{iar}/reject',  [IarController::class, 'reject'])->name('iar.reject');

        // RIS — creation moved to CCIS (see ccis.procurement.ris.store).
        // issue()/deny() ARE the approve/reject actions here.
        Route::get('/ris/{ris}/print',  [RisController::class, 'printView'])->name('ris.print');
        Route::post('/ris/{ris}/issue', [RisController::class, 'issue'])->name('ris.issue');
        Route::post('/ris/{ris}/deny',  [RisController::class, 'deny'])->name('ris.deny');

        // Activity Designs (PPMP) — reviewed in the Procurement page's
        // "Activity Design" tab; the GET below just redirects there so
        // notification links keep working.
        Route::get('/activity-designs',                     [ActivityDesignController::class, 'index'])->name('activity-designs.index');
        Route::post('/activity-designs/{activity}/approve', [ActivityDesignController::class, 'approve'])->name('activity-designs.approve');
        Route::post('/activity-designs/{activity}/reject',  [ActivityDesignController::class, 'reject'])->name('activity-designs.reject');
        Route::get('/activity-designs/{activity}/print',    [ActivityDesignController::class, 'printView'])->name('activity-designs.print');

        // Purchase Requests from CCIS (URLs/route names stay "ccis-requests"
        // so existing links keep working) — static routes BEFORE {req} wildcard
        Route::get('/ccis-requests/live',                 [DeptRequestController::class, 'liveData'])->name('ccis-requests.live');
        Route::get('/ccis-requests',                       [DeptRequestController::class, 'index'])->name('ccis-requests.index');
        Route::post('/ccis-requests/{req}/approve',        [DeptRequestController::class, 'approve'])->name('ccis-requests.approve');
        Route::post('/ccis-requests/{req}/disapprove',     [DeptRequestController::class, 'disapprove'])->name('ccis-requests.disapprove');
        Route::post('/ccis-requests/{req}/mark-delivered', [DeptRequestController::class, 'markDelivered'])->name('ccis-requests.mark-delivered');
        Route::post('/ccis-requests/{req}/message',        [DeptRequestController::class, 'message'])->name('ccis-requests.message');
        Route::get('/ccis-requests/{req}/messages',        [DeptRequestController::class, 'getMessages'])->name('ccis-requests.messages');
    });