<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockTransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware(['auth'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:super_admin')->group(function (): void {
        Route::resource('outlets', OutletController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('products', ProductController::class);
    });

    Route::middleware('role:super_admin,outlet_manager,staff')->group(function (): void {
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    });

    Route::middleware('role:super_admin,outlet_manager')->group(function (): void {
        Route::get('stock-transfers', [StockTransferController::class, 'index'])->name('stock-transfers.index');
        Route::get('stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::post('stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');
        Route::post('stock-transfers/{stockTransfer}/approve', [StockTransferController::class, 'approve'])->name('stock-transfers.approve');
        Route::post('stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])->name('stock-transfers.receive');
    });

    Route::middleware('role:super_admin,outlet_manager,staff')->group(function (): void {
        Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::middleware('role:super_admin,outlet_manager')->group(function (): void {
        Route::get('reports/daily-sales', [ReportController::class, 'dailySales'])->name('reports.daily-sales');
        Route::get('reports/monthly-sales', [ReportController::class, 'monthlySales'])->name('reports.monthly-sales');
        Route::get('reports/outlet-stock', [ReportController::class, 'outletStock'])->name('reports.outlet-stock');
        Route::get('reports/low-stock', [ReportController::class, 'lowStock'])->name('reports.low-stock');
    });
});
