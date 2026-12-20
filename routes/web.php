<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivityAttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuideController;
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
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\PpmpController          as AdminPpmp;

// CCIS Controllers
use App\Http\Controllers\Ccis\DashboardController       as CcisDashboard;
use App\Http\Controllers\Ccis\RequestController         as CcisRequestCtrl;
use App\Http\Controllers\Ccis\ReportController          as CcisReport;
use App\Http\Controllers\Ccis\InventoryController       as CcisInventory;
use App\Http\Controllers\Ccis\ProcurementController     as CcisProcurement;
use App\Http\Controllers\Ccis\PpmpController            as CcisPpmp;

// Public pages
Route::post('/login',  [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
Route::middleware('throttle:app')->group(function () {
    Route::get('/',        fn() => redirect()->route('login'));
    Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/privacy', 'privacy')->name('privacy');
});

Route::middleware('auth')->get('/ccis', fn() => redirect()->route('ccis.dashboard'));

// Notifications
Route::middleware(['auth', 'throttle:app'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/',               [NotificationController::class, 'index'])->name('index');
    Route::get('/fetch',          [NotificationController::class, 'fetch'])->name('fetch');
    Route::get('/{notification}/open', [NotificationController::class, 'open'])->name('open');
    Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('markAllRead');
});

// Activity Design PDFs
Route::middleware(['auth', 'role:admin,ccis', 'throttle:app'])
    ->get('/activity-designs/{activity}/attachment', [ActivityAttachmentController::class, 'show'])
    ->name('activity-designs.attachment');

// Remembers that the first-time tour was seen
Route::middleware(['auth', 'throttle:app'])
    ->post('/tour/done', [GuideController::class, 'tourDone'])
    ->name('tour.done');

// CCIS routes
Route::middleware(['auth', 'role:ccis', 'throttle:app'])
    ->prefix('ccis')
    ->name('ccis.')
    ->group(function () {
        Route::get('/dashboard',                [CcisDashboard::class,   'index'])->name('dashboard');
        Route::get('/reports',                  [CcisReport::class,      'index'])->name('reports.index');
        Route::get('/inventory',                [CcisInventory::class,   'index'])->name('inventory.index');

        // User guide
        Route::get('/guide',                    [GuideController::class, 'index'])->name('guide');

        // Activity Designs
        Route::post('/activities',              [CcisRequestCtrl::class, 'storeActivity'])->middleware('throttle:uploads')->name('activities.store');
        Route::post('/activities/{activity}/attach-pdf', [CcisRequestCtrl::class, 'attachPdf'])->middleware('throttle:uploads')->name('activities.attach-pdf');

        // Purchase Requests
        Route::get('/requests/live',            [CcisRequestCtrl::class, 'liveData'])->name('requests.live');
        Route::get('/requests',                 [CcisRequestCtrl::class, 'index'])->name('requests.index');
        Route::post('/requests',                [CcisRequestCtrl::class, 'store'])->name('requests.store');
        Route::get('/requests/{req}/print',     [CcisRequestCtrl::class, 'printView'])->name('requests.print');
        Route::post('/requests/{req}/agree',    [CcisRequestCtrl::class, 'agree'])->name('requests.agree');
        Route::post('/requests/{req}/disagree', [CcisRequestCtrl::class, 'disagree'])->name('requests.disagree');
        Route::post('/requests/{req}/confirm-received', [CcisRequestCtrl::class, 'confirmReceived'])->name('requests.confirm-received');
        Route::post('/requests/{req}/message',  [CcisRequestCtrl::class, 'message'])->middleware('throttle:chat')->name('requests.message');
        Route::get('/requests/{req}/messages',  [CcisRequestCtrl::class, 'getMessages'])->name('requests.messages');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Project Procurement Management Plans (PPMP)
        Route::scopeBindings()->prefix('ppmp')->name('ppmp.')->group(function () {
            Route::post('/',                      [CcisPpmp::class, 'store'])->name('store');
            Route::put('/{ppmp}',                 [CcisPpmp::class, 'update'])->name('update');
            Route::delete('/{ppmp}',              [CcisPpmp::class, 'destroy'])->name('destroy');
            Route::get('/{ppmp}/print',           [CcisPpmp::class, 'printView'])->name('print');
            Route::post('/{ppmp}/submit',         [CcisPpmp::class, 'submit'])->name('submit');
            Route::post('/{ppmp}/items',          [CcisPpmp::class, 'storeItem'])->name('items.store');
            Route::put('/{ppmp}/items/{item}',    [CcisPpmp::class, 'updateItem'])->name('items.update');
            Route::delete('/{ppmp}/items/{item}', [CcisPpmp::class, 'destroyItem'])->name('items.destroy');
        });

        // Procurement: Purchase Orders, Inspection (IAR) and Requisitions (RIS)
        Route::get('/procurement/po/{po}/print',   [CcisProcurement::class, 'printPo'])->name('procurement.po.print');
        Route::get('/procurement/iar/{iar}/print', [CcisProcurement::class, 'printIar'])->name('procurement.iar.print');
        Route::get('/procurement/ris/{ris}/print', [CcisProcurement::class, 'printRis'])->name('procurement.ris.print');

        Route::get('/procurement/{tab?}',        [CcisProcurement::class, 'index'])->name('procurement.index');
        Route::post('/procurement/po',           [CcisProcurement::class, 'storePo'])->name('procurement.po.store');
        Route::put('/procurement/po/{po}',       [CcisProcurement::class, 'updatePo'])->name('procurement.po.update');
        Route::post('/procurement/iar/{iar}/accept', [CcisProcurement::class, 'acceptIar'])->name('procurement.iar.accept');
        Route::post('/procurement/iar/{iar}/reject', [CcisProcurement::class, 'rejectIar'])->name('procurement.iar.reject');
        Route::post('/procurement/ris',          [CcisProcurement::class, 'storeRis'])->name('procurement.ris.store');
        Route::post('/procurement/iar/{iar}/request-ris',      [CcisProcurement::class, 'requestRisFromIar'])->name('procurement.iar.request-ris');
        Route::post('/procurement/ris/{ris}/confirm-received', [CcisProcurement::class, 'confirmRisReceived'])->name('procurement.ris.confirm-received');
    });

// Admin (Supply Office) routes
Route::middleware(['auth', 'role:admin', 'throttle:app'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        // Inventory
        Route::get('/inventory',                  [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory',                 [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{item}',           [InventoryController::class, 'update'])->name('inventory.update');
        Route::get('/inventory/{item}/stock-card', [InventoryController::class, 'stockCard'])->name('inventory.stock-card');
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

        // Activity log
        Route::get('/activity-log',               [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('/activity-log/export',        [ActivityLogController::class, 'export'])->name('activity-log.export');

        // User guide
        Route::get('/guide',                      [GuideController::class, 'index'])->name('guide');

        // Settings
        Route::get('/settings',                   [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings',                   [SettingsController::class, 'update'])->name('settings.update');

        // Users
        Route::get('/users',                      [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users',                     [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}',               [UserManagementController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password',      [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}',            [UserManagementController::class, 'destroy'])->name('users.destroy');

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Procurement page
        Route::get('/procurement/{tab?}', [ProcurementController::class, 'index'])->name('procurement.index');

        // Project Procurement Management Plans (PPMP)
        Route::get('/ppmp/{ppmp}/print',    [AdminPpmp::class, 'printView'])->name('ppmp.print');
        Route::post('/ppmp/{ppmp}/approve', [AdminPpmp::class, 'approve'])->name('ppmp.approve');
        Route::post('/ppmp/{ppmp}/return',  [AdminPpmp::class, 'return'])->name('ppmp.return');

        // Purchase Orders
        Route::post('/po/{po}/approve', [PurchaseOrderController::class, 'approve'])->name('po.approve');
        Route::post('/po/{po}/reject',  [PurchaseOrderController::class, 'reject'])->name('po.reject');
        Route::get('/po/{po}/print',    [PurchaseOrderController::class, 'printView'])->name('po.print');
        Route::post('/po/{po}/cost',         [PurchaseOrderController::class, 'updateCost'])->name('po.cost');
        Route::post('/po/{po}/process',      [PurchaseOrderController::class, 'process'])->name('po.process');
        Route::post('/po/{po}/deliver',      [PurchaseOrderController::class, 'deliver'])->name('po.deliver');
        Route::post('/po/{po}/cancel',       [PurchaseOrderController::class, 'cancel'])->name('po.cancel');

        // Inspection (IAR)
        Route::get('/iar/{iar}/print',       [IarController::class, 'printView'])->name('iar.print');
        Route::post('/iar/{iar}/redeliver',  [IarController::class, 'redeliver'])->name('iar.redeliver');

        // Requisitions (RIS)
        Route::get('/ris/{ris}/print',  [RisController::class, 'printView'])->name('ris.print');
        Route::post('/ris/{ris}/issue', [RisController::class, 'issue'])->name('ris.issue');
        Route::post('/ris/{ris}/deny',  [RisController::class, 'deny'])->name('ris.deny');

        // Activity Designs
        Route::get('/activity-designs',                     [ActivityDesignController::class, 'index'])->name('activity-designs.index');
        Route::post('/activity-designs/{activity}/approve', [ActivityDesignController::class, 'approve'])->name('activity-designs.approve');
        Route::post('/activity-designs/{activity}/reject',  [ActivityDesignController::class, 'reject'])->name('activity-designs.reject');
        Route::get('/activity-designs/{activity}/print',    [ActivityDesignController::class, 'printView'])->name('activity-designs.print');

        // Purchase Requests
        Route::get('/ccis-requests/live',                 [DeptRequestController::class, 'liveData'])->name('ccis-requests.live');
        Route::get('/ccis-requests',                       [DeptRequestController::class, 'index'])->name('ccis-requests.index');
        Route::get('/ccis-requests/{req}/print',           [DeptRequestController::class, 'printView'])->name('ccis-requests.print');
        Route::post('/ccis-requests/{req}/approve',        [DeptRequestController::class, 'approve'])->name('ccis-requests.approve');
        Route::post('/ccis-requests/{req}/disapprove',     [DeptRequestController::class, 'disapprove'])->name('ccis-requests.disapprove');
        Route::post('/ccis-requests/{req}/mark-delivered', [DeptRequestController::class, 'markDelivered'])->name('ccis-requests.mark-delivered');
        Route::post('/ccis-requests/{req}/message',        [DeptRequestController::class, 'message'])->middleware('throttle:chat')->name('ccis-requests.message');
        Route::get('/ccis-requests/{req}/messages',        [DeptRequestController::class, 'getMessages'])->name('ccis-requests.messages');
    });