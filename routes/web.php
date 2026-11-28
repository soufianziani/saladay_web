<?php

use App\Http\Controllers\CustomerOrderController;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/customer-order', [App\Http\Controllers\CustomerOrderController::class, 'index'])->name('customer.order');
Route::post('/customer-order', [App\Http\Controllers\CustomerOrderController::class, 'store'])->name('customer.order.store');
Route::get('/customer-order/receipt/{id}', [App\Http\Controllers\CustomerOrderController::class, 'getReceipt'])->name('customer.order.receipt');
Route::post('/customer-order/temporary-receipt', [App\Http\Controllers\CustomerOrderController::class, 'getTemporaryReceipt'])->name('customer.order.temporary-receipt');
Route::post('/customer-order/filtered-receipt', [App\Http\Controllers\CustomerOrderController::class, 'getFilteredReceipt'])->name('customer.order.filtered-receipt');
Route::post('/customer-order/direct-print', [App\Http\Controllers\CustomerOrderController::class, 'directPrint'])->name('customer.order.direct-print');
Route::post('/customer-order/open-drawer', [App\Http\Controllers\CustomerOrderController::class, 'openDrawer'])->name('customer.order.open-drawer');
Route::post('/customer-order/verify-pin', [App\Http\Controllers\CustomerOrderController::class, 'verifyPin'])->name('customer.order.verify-pin');
Route::post('/customer-order/reset-daily-counter', [App\Http\Controllers\CustomerOrderController::class, 'resetDailyCounter'])->name('customer.order.reset-daily-counter');
Route::get('/customer-order/recent', [App\Http\Controllers\CustomerOrderController::class, 'recentOrders'])->name('customer.order.recent');
Route::get('/promos', [App\Http\Controllers\CustomerOrderController::class, 'promosIndex'])->name('promos.index');
Route::post('/promos', [App\Http\Controllers\CustomerOrderController::class, 'promosStore'])->name('promos.store');
Route::delete('/promos/{id}', [App\Http\Controllers\CustomerOrderController::class, 'promosDestroy'])->name('promos.destroy');
Route::delete('/customer-order/{id}', [App\Http\Controllers\CustomerOrderController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('customer.order.destroy');

Route::get('/stock-order', [App\Http\Controllers\StockOrderController::class, 'index'])->name('stock.order');
Route::post('/stock-order', [App\Http\Controllers\StockOrderController::class, 'store'])->name('stock.order.store');
Route::get('/stock-order/receipt/{id}', [App\Http\Controllers\StockOrderController::class, 'getReceipt'])->name('stock.order.receipt');
Route::post('/stock-order/temporary-receipt', [App\Http\Controllers\StockOrderController::class, 'getTemporaryReceipt'])->name('stock.order.temporary-receipt');
Route::post('/stock-order/filtered-receipt', [App\Http\Controllers\StockOrderController::class, 'getFilteredReceipt'])->name('stock.order.filtered-receipt');
Route::delete('/stock-order/{id}', [App\Http\Controllers\StockOrderController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('stock.order.destroy');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/orders', function () {
    $orders = \App\Models\Order::with(['orderItems.product'])
        ->orderBy('created_at', 'desc')
        ->get();
        
    return Inertia::render('Orders', [
        'orders' => $orders
    ]);
})->middleware(['auth', 'verified'])->name('orders');

Route::get('/personal-invoice', function () {
    return Inertia::render('PersonalInvoice');
})->name('personal.invoice');

Route::get('/set-locale/{locale}', function ($locale) {
    if (in_array($locale, ['ar', 'fr', 'en'])) {
        session()->put('locale', $locale);
    }
    return redirect()->back();
})->name('set-locale');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
