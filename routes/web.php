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
use App\Http\Controllers\Admin\NotificationController;

// PPMP Controllers
use App\Http\Controllers\Ppmp\DashboardController       as PpmpDashboard;
use App\Http\Controllers\Ppmp\PrController;
use App\Http\Controllers\Ppmp\PurchaseOrderController;
use App\Http\Controllers\Ppmp\DeptRequestController;

// CCIS Controllers
use App\Http\Controllers\Ccis\DashboardController       as CcisDashboard;
use App\Http\Controllers\Ccis\RequestController         as CcisRequestCtrl;
use App\Http\Controllers\Ccis\ReportController          as CcisReport;

/* ══════════════════════════════════════════════════════
   PUBLIC
══════════════════════════════════════════════════════ */
Route::get('/',        fn() => redirect()->route('login'));
Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->get('/ccis',       fn() => redirect()->route('ccis.dashboard'));
Route::middleware('auth')->get('/admin/ppmp', fn() => redirect()->route('admin.ppmp.dashboard'));

/* ══════════════════════════════════════════════════════
   CCIS ONLY
══════════════════════════════════════════════════════ */
Route::middleware(['auth', 'role:ccis'])
    ->prefix('ccis')
    ->name('ccis.')
    ->group(function () {
        Route::get('/dashboard',                [CcisDashboard::class,   'index'])->name('dashboard');
        Route::get('/reports',                  [CcisReport::class,      'index'])->name('reports.index');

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
   ADMIN ONLY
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
        Route::get('/inventory/live',             [InventoryController::class, 'liveData'])->name('inventory.live');

        // Transactions
        Route::get('/transactions',               [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions',              [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/print',         [TransactionController::class, 'printView'])->name('transactions.print');
        Route::get('/transactions/export',        [TransactionController::class, 'export'])->name('transactions.export');
        Route::get('/transactions/live',          [TransactionController::class, 'liveData'])->name('transactions.live');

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

        // Admin-only PO actions
        Route::post('/po/{po}/approve',           [PurchaseOrderController::class, 'approve'])->name('po.approve');
        Route::post('/po/{po}/process',           [PurchaseOrderController::class, 'process'])->name('po.process');
        Route::post('/po/{po}/deliver',           [PurchaseOrderController::class, 'deliver'])->name('po.deliver');
        Route::post('/po/{po}/generate-iar',      [PurchaseOrderController::class, 'generateIar'])->name('po.generate-iar');
        Route::post('/po/{po}/cancel',            [PurchaseOrderController::class, 'cancel'])->name('po.cancel');

        // Supply Requests — Admin stock verification view
        Route::get('/supply-requests',            [DeptRequestController::class, 'adminIndex'])->name('supply-requests.index');

        // Admin dept-request actions
        Route::post('/dept-requests/{req}/admin-approve',    [DeptRequestController::class, 'adminApprove'])->name('dept-requests.admin-approve');
        Route::post('/dept-requests/{req}/admin-partial',    [DeptRequestController::class, 'adminPartial'])->name('dept-requests.admin-partial');
        Route::post('/dept-requests/{req}/admin-disapprove', [DeptRequestController::class, 'adminDisapprove'])->name('dept-requests.admin-disapprove');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Notifications
        Route::get('/notifications/fetch',          [NotificationController::class, 'fetch'])->name('notifications.fetch');
        Route::post('/notifications/{n}/read',      [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    });

/* ══════════════════════════════════════════════════════
   SHARED — Admin + PPMP
══════════════════════════════════════════════════════ */
Route::middleware(['auth', 'role:admin,ppmp'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Notifications
        Route::get('/notifications/fetch',          [NotificationController::class, 'fetch'])->name('notifications.fetch');
        Route::post('/notifications/{n}/read',      [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');

        // PPMP Dashboard & Procurement Plan
        Route::get('/ppmp/dashboard',           [PpmpDashboard::class, 'dashboard'])->name('ppmp.dashboard');
        Route::get('/ppmp',                     [PpmpDashboard::class, 'index'])->name('ppmp.index');
        Route::post('/ppmp',                    [PpmpDashboard::class, 'store'])->name('ppmp.store');
        Route::put('/ppmp/{ppmp}',              [PpmpDashboard::class, 'update'])->name('ppmp.update');
        Route::delete('/ppmp/{ppmp}',           [PpmpDashboard::class, 'destroy'])->name('ppmp.destroy');
        Route::post('/ppmp/{ppmp}/approve',     [PpmpDashboard::class, 'approve'])->name('ppmp.approve');
        Route::post('/ppmp/{ppmp}/reject',      [PpmpDashboard::class, 'reject'])->name('ppmp.reject');
        Route::post('/ppmp/{ppmp}/generate-pr', [PpmpDashboard::class, 'generatePr'])->name('ppmp.generate-pr');
        Route::get('/ppmp/print', [PpmpDashboard::class, 'printView'])->name('ppmp.print');
        Route::get('/ppmp/report', [PpmpDashboard::class, 'reportView'])->name('ppmp.report');

        // Purchase Request — static routes BEFORE {pr} wildcard
        Route::get('/pr/live',          [PrController::class, 'liveData'])->name('pr.live');
        Route::get('/pr',               [PrController::class, 'index'])->name('pr.index');
        Route::post('/pr',              [PrController::class, 'store'])->name('pr.store');
        Route::get('/pr/{pr}/print',    [PrController::class, 'printView'])->name('pr.print');
        // ✅ FIX: destroy moved here so PPMP can also delete PR
        Route::delete('/pr/{pr}',       [PrController::class, 'destroy'])->name('pr.destroy');

        // Purchase Order — static routes BEFORE {po} wildcard
        Route::get('/po',               [PurchaseOrderController::class, 'index'])->name('po.index');
        Route::post('/po',              [PurchaseOrderController::class, 'store'])->name('po.store');
        Route::get('/po/{po}/print',    [PurchaseOrderController::class, 'printView'])->name('po.print');

        // Department Requests — static routes BEFORE {req} wildcard
        Route::get('/dept-requests/live',                   [DeptRequestController::class, 'liveData'])->name('dept-requests.live');
        Route::get('/dept-requests',                        [DeptRequestController::class, 'index'])->name('dept-requests.index');

        // PPMP dept-request actions
        Route::post('/dept-requests/{req}/send-to-admin',  [DeptRequestController::class, 'sendToAdmin'])->name('dept-requests.send-to-admin');
        Route::post('/dept-requests/{req}/approve',        [DeptRequestController::class, 'approve'])->name('dept-requests.approve');
        Route::post('/dept-requests/{req}/partial',        [DeptRequestController::class, 'partial'])->name('dept-requests.partial');
        Route::post('/dept-requests/{req}/disapprove',     [DeptRequestController::class, 'disapprove'])->name('dept-requests.disapprove');
        Route::post('/dept-requests/{req}/final-approve',  [DeptRequestController::class, 'finalApprove'])->name('dept-requests.final-approve');
        Route::post('/dept-requests/{req}/message',        [DeptRequestController::class, 'message'])->name('dept-requests.message');
        Route::get('/dept-requests/{req}/messages',        [DeptRequestController::class, 'getMessages'])->name('dept-requests.messages');
    });