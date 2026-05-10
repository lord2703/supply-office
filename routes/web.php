<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserManagementController;

use App\Http\Controllers\Ppmp\DashboardController as PpmpDashboard;
use App\Http\Controllers\Ppmp\PrController;
use App\Http\Controllers\Ppmp\PurchaseOrderController;
use App\Http\Controllers\Ppmp\IarController;
use App\Http\Controllers\Ppmp\RisController;

/* ── Public ─────────────────────────────────────────── */
Route::get('/',        fn() => redirect()->route('login'));
Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* ── Admin only ─────────────────────────────────────── */
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        // Inventory
        Route::get('/inventory',                    [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory',                   [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{item}',             [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{item}',          [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::patch('/inventory/{item}/increment', [InventoryController::class, 'increment'])->name('inventory.increment');
        Route::patch('/inventory/{item}/decrement', [InventoryController::class, 'decrement'])->name('inventory.decrement');

        // Transactions
        Route::get('/transactions',          [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions',         [TransactionController::class, 'store'])->name('transactions.store');
        Route::delete('/transactions/{txn}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
        Route::get('/transactions/print',    [TransactionController::class, 'printView'])->name('transactions.print');
        Route::get('/transactions/export',   [TransactionController::class, 'export'])->name('transactions.export');

        // Suppliers
        Route::get('/suppliers',               [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers',              [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}',    [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // Departments
        Route::get('/departments',                [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments',               [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}',   [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}',[DepartmentController::class, 'destroy'])->name('departments.destroy');

        // Reports
        Route::get('/reports',        [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print',  [ReportController::class, 'printView'])->name('reports.print');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        // User Management
        Route::get('/settings/users',             [UserManagementController::class, 'index'])->name('settings.users.index');
        Route::get('/settings/users/create',      [UserManagementController::class, 'create'])->name('settings.users.create');
        Route::post('/settings/users',            [UserManagementController::class, 'store'])->name('settings.users.store');
        Route::get('/settings/users/{user}/edit', [UserManagementController::class, 'edit'])->name('settings.users.edit');
        Route::put('/settings/users/{user}',      [UserManagementController::class, 'update'])->name('settings.users.update');
        Route::delete('/settings/users/{user}',   [UserManagementController::class, 'destroy'])->name('settings.users.destroy');
    });

/* ── Shared (admin + ppmp) ──────────────────────────── */
Route::middleware(['auth', 'role:admin,ppmp'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Profile
        Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // PPMP
        Route::get('/ppmp',                     [PpmpDashboard::class, 'index'])->name('ppmp.index');
        Route::post('/ppmp',                    [PpmpDashboard::class, 'store'])->name('ppmp.store');
        Route::put('/ppmp/{ppmp}',              [PpmpDashboard::class, 'update'])->name('ppmp.update');
        Route::delete('/ppmp/{ppmp}',           [PpmpDashboard::class, 'destroy'])->name('ppmp.destroy');
        Route::post('/ppmp/{ppmp}/approve',     [PpmpDashboard::class, 'approve'])->name('ppmp.approve');
        Route::post('/ppmp/{ppmp}/reject',      [PpmpDashboard::class, 'reject'])->name('ppmp.reject');
        Route::post('/ppmp/{ppmp}/generate-pr', [PpmpDashboard::class, 'generatePr'])->name('ppmp.generate-pr');

        // PR
        Route::get('/pr',                   [PrController::class, 'index'])->name('pr.index');
        Route::post('/pr/{pr}/approve',     [PrController::class, 'approve'])->name('pr.approve');
        Route::post('/pr/{pr}/reject',      [PrController::class, 'reject'])->name('pr.reject');
        Route::post('/pr/{pr}/generate-po', [PrController::class, 'generatePo'])->name('pr.generate-po');
        Route::get('/pr/{pr}/print',        [PrController::class, 'printView'])->name('pr.print');
        Route::delete('/pr/{pr}',           [PrController::class, 'destroy'])->name('pr.destroy');

        // Purchase Order
        Route::get('/po',                    [PurchaseOrderController::class, 'index'])->name('po.index');
        Route::post('/po/{po}/deliver',      [PurchaseOrderController::class, 'deliver'])->name('po.deliver');
        Route::post('/po/{po}/generate-iar', [PurchaseOrderController::class, 'generateIar'])->name('po.generate-iar');
        Route::post('/po/{po}/cancel',       [PurchaseOrderController::class, 'cancel'])->name('po.cancel');
        Route::get('/po/{po}/print',         [PurchaseOrderController::class, 'printView'])->name('po.print');

        // IAR
        Route::get('/iar',               [IarController::class, 'index'])->name('iar.index');
        Route::post('/iar/{iar}/accept', [IarController::class, 'accept'])->name('iar.accept');
        Route::post('/iar/{iar}/reject', [IarController::class, 'reject'])->name('iar.reject');
        Route::get('/iar/{iar}/print',   [IarController::class, 'printView'])->name('iar.print');

        // RIS
        Route::get('/ris',              [RisController::class, 'index'])->name('ris.index');
        Route::post('/ris',             [RisController::class, 'store'])->name('ris.store');
        Route::post('/ris/{ris}/issue', [RisController::class, 'issue'])->name('ris.issue');
        Route::post('/ris/{ris}/deny',  [RisController::class, 'deny'])->name('ris.deny');
        Route::get('/ris/{ris}/print',  [RisController::class, 'printView'])->name('ris.print');
    });