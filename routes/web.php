<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

// Admin Controllers
use App\Http\Controllers\Admin\DashboardController      as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\PrController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\DeptRequestController;
use App\Http\Controllers\Admin\IarController;
use App\Http\Controllers\Admin\RisController;
use App\Http\Controllers\Admin\ActivityDesignController;

// CCIS Controllers
use App\Http\Controllers\Ccis\DashboardController       as CcisDashboard;
use App\Http\Controllers\Ccis\RequestController         as CcisRequestCtrl;
use App\Http\Controllers\Ccis\ReportController          as CcisReport;
use App\Http\Controllers\Ccis\InventoryController       as CcisInventory;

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

        // Static routes BEFORE wildcard {req}
        Route::get('/requests/live',            [CcisRequestCtrl::class, 'liveData'])->name('requests.live');
        Route::get('/requests',                 [CcisRequestCtrl::class, 'index'])->name('requests.index');
        Route::post('/requests',                [CcisRequestCtrl::class, 'store'])->name('requests.store');
        Route::post('/requests/{req}/agree',    [CcisRequestCtrl::class, 'agree'])->name('requests.agree');
        Route::post('/requests/{req}/disagree', [CcisRequestCtrl::class, 'disagree'])->name('requests.disagree');
        Route::post('/requests/{req}/message',  [CcisRequestCtrl::class, 'message'])->name('requests.message');
        Route::get('/requests/{req}/messages',  [CcisRequestCtrl::class, 'getMessages'])->name('requests.messages');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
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
        Route::get('/live-data', [AdminDashboard::class, 'liveData'])->name('live-data');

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

        // Suppliers
        Route::get('/suppliers',                  [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers',                 [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}',       [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}',    [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // Departments
        Route::get('/departments',                [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments',               [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}',   [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}',[DepartmentController::class, 'destroy'])->name('departments.destroy');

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

        // Purchase Request — static routes BEFORE {pr} wildcard
        Route::get('/pr/live',          [PrController::class, 'liveData'])->name('pr.live');
        Route::get('/pr',               [PrController::class, 'index'])->name('pr.index');
        Route::post('/pr',              [PrController::class, 'store'])->name('pr.store');
        Route::get('/pr/{pr}/print',    [PrController::class, 'printView'])->name('pr.print');
        Route::delete('/pr/{pr}',       [PrController::class, 'destroy'])->name('pr.destroy');

        // Purchase Order
        Route::get('/po',               [PurchaseOrderController::class, 'index'])->name('po.index');
        Route::post('/po',              [PurchaseOrderController::class, 'store'])->name('po.store');
        Route::get('/po/{po}/print',    [PurchaseOrderController::class, 'printView'])->name('po.print');
        Route::post('/po/{po}/process',      [PurchaseOrderController::class, 'process'])->name('po.process');
        Route::post('/po/{po}/deliver',      [PurchaseOrderController::class, 'deliver'])->name('po.deliver');
        Route::post('/po/{po}/cancel',       [PurchaseOrderController::class, 'cancel'])->name('po.cancel');
        Route::post('/po/{po}/generate-iar', [PurchaseOrderController::class, 'generateIar'])->name('po.generate-iar');

        // IAR — inspection & acceptance
        Route::get('/iar',                [IarController::class, 'index'])->name('iar.index');
        Route::post('/iar/{iar}/accept',  [IarController::class, 'accept'])->name('iar.accept');
        Route::post('/iar/{iar}/reject',  [IarController::class, 'reject'])->name('iar.reject');

        // RIS — requisition & issue slips
        Route::get('/ris',              [RisController::class, 'index'])->name('ris.index');
        Route::post('/ris',             [RisController::class, 'store'])->name('ris.store');
        Route::post('/ris/{ris}/issue', [RisController::class, 'issue'])->name('ris.issue');
        Route::post('/ris/{ris}/deny',  [RisController::class, 'deny'])->name('ris.deny');

        // Activity Designs — proposal review (approve / reject with remarks)
        Route::get('/activity-designs',                     [ActivityDesignController::class, 'index'])->name('activity-designs.index');
        Route::post('/activity-designs/{activity}/approve', [ActivityDesignController::class, 'approve'])->name('activity-designs.approve');
        Route::post('/activity-designs/{activity}/reject',  [ActivityDesignController::class, 'reject'])->name('activity-designs.reject');

        // Department Requests (from CCIS) — static routes BEFORE {req} wildcard
        Route::get('/dept-requests/live',                 [DeptRequestController::class, 'liveData'])->name('dept-requests.live');
        Route::get('/dept-requests',                       [DeptRequestController::class, 'index'])->name('dept-requests.index');
        Route::post('/dept-requests/{req}/approve',        [DeptRequestController::class, 'approve'])->name('dept-requests.approve');
        Route::post('/dept-requests/{req}/partial',        [DeptRequestController::class, 'partial'])->name('dept-requests.partial');
        Route::post('/dept-requests/{req}/disapprove',     [DeptRequestController::class, 'disapprove'])->name('dept-requests.disapprove');
        Route::post('/dept-requests/{req}/message',        [DeptRequestController::class, 'message'])->name('dept-requests.message');
        Route::get('/dept-requests/{req}/messages',        [DeptRequestController::class, 'getMessages'])->name('dept-requests.messages');
    });