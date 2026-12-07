<?php

/*
|--------------------------------------------------------------------------
| REST API (PRD 6.3)
|--------------------------------------------------------------------------
| Prefix /api, wajib login admin (session), CSRF aktif untuk POST/PUT/DELETE,
| dan dibatasi 60 request/menit. Lihat bootstrap/app.php.
*/

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use Illuminate\Support\Facades\Route;

Route::apiResource('products', ProductController::class);

Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');

Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
Route::put('sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');

Route::get('sales/{sale}/payments', [SaleController::class, 'payments'])->name('sales.payments.index');
Route::post('sales/{sale}/payments', [SaleController::class, 'storePayment'])->name('sales.payments.store');
Route::post('payments/{payment}/confirm', [SaleController::class, 'confirmPayment'])->name('payments.confirm');

Route::prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('summary', [DashboardController::class, 'summary'])->name('summary');
    Route::get('sales-chart', [DashboardController::class, 'salesChart'])->name('sales-chart');
    Route::get('recent-sales', [DashboardController::class, 'recentSales'])->name('recent-sales');
    Route::get('low-stock', [DashboardController::class, 'lowStock'])->name('low-stock');
});

Route::get('reports/sales', [DashboardController::class, 'salesReport'])->name('reports.sales');
