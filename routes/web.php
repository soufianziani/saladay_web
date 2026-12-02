<?php

use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CashSessionController;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/pos/employees', [App\Http\Controllers\PosAuthController::class, 'employees'])->name('pos.employees');
Route::post('/pos/login-pin', [App\Http\Controllers\PosAuthController::class, 'loginWithPin'])->name('pos.login-pin');
Route::post('/pos/logout', [App\Http\Controllers\PosAuthController::class, 'logout'])->name('pos.logout');

Route::get('/customer-order', [App\Http\Controllers\CustomerOrderController::class, 'index'])->name('customer.order');
Route::middleware(['pos.auth'])->group(function () {
    Route::get('/pos/{section}', fn (string $section) => Inertia::render('PosSection', ['section' => $section]))
        ->whereIn('section', ['kitchen', 'expenses', 'customers', 'loyalty'])
        ->middleware('auth')
        ->name('pos.section');
    Route::post('/customer-order', [App\Http\Controllers\CustomerOrderController::class, 'store'])->name('customer.order.store');
    Route::post('/customer-order/{id}/reprint', [App\Http\Controllers\CustomerOrderController::class, 'reprint'])->name('customer.order.reprint');
    Route::middleware(['auth'])->group(function () {
        Route::post('/pos/shifts/open', [CashSessionController::class, 'open'])->name('pos.shifts.open');
        Route::get('/pos/shifts/total', [CashSessionController::class, 'total'])->name('pos.shifts.total');
        Route::post('/pos/shifts/close', [CashSessionController::class, 'close'])->name('pos.shifts.close');
        Route::get('/pos/shifts/{id}/result', [CashSessionController::class, 'result'])->name('pos.shifts.result');
        Route::post('/pos/shifts/{id}/print-reports', [CashSessionController::class, 'printReports'])->name('pos.shifts.print-reports');
    });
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

    Route::get('/stock-order', [App\Http\Controllers\StockOrderController::class, 'index'])->name('stock.order');
    Route::post('/stock-order', [App\Http\Controllers\StockOrderController::class, 'store'])->name('stock.order.store');
    Route::get('/stock-order/receipt/{id}', [App\Http\Controllers\StockOrderController::class, 'getReceipt'])->name('stock.order.receipt');
    Route::post('/stock-order/temporary-receipt', [App\Http\Controllers\StockOrderController::class, 'getTemporaryReceipt'])->name('stock.order.temporary-receipt');
    Route::post('/stock-order/filtered-receipt', [App\Http\Controllers\StockOrderController::class, 'getFilteredReceipt'])->name('stock.order.filtered-receipt');

    Route::get('/personal-invoice', [App\Http\Controllers\PersonalInvoiceController::class, 'index'])->name('personal.invoice');
    Route::post('/personal-invoice', [App\Http\Controllers\PersonalInvoiceController::class, 'store'])->name('personal.invoice.store');
    Route::post('/personal-invoice/{id}/reprint', [App\Http\Controllers\PersonalInvoiceController::class, 'reprint'])->name('personal.invoice.reprint');

    Route::get('/complimentary-meals', [App\Http\Controllers\ComplimentaryMealController::class, 'index'])->name('complimentary.index');
    Route::post('/complimentary-meals', [App\Http\Controllers\ComplimentaryMealController::class, 'store'])->name('complimentary.store');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/pos/cash-counts', [CashSessionController::class, 'history'])->name('pos.shifts.history');
    Route::patch('/pos/cash-counts/{id}', [CashSessionController::class, 'correct'])->name('pos.shifts.correct');
    Route::post('/complimentary-meals/{id}/reprint', [App\Http\Controllers\ComplimentaryMealController::class, 'reprint'])->name('complimentary.reprint');
    Route::post('/complimentary-meals/{id}/cancel', [App\Http\Controllers\ComplimentaryMealController::class, 'cancel'])->name('complimentary.cancel');
    Route::get('/complimentary-meals/{id}/tickets', [App\Http\Controllers\ComplimentaryMealController::class, 'tickets'])->name('complimentary.tickets');
    Route::get('/complimentary-meals/analytics', [App\Http\Controllers\ComplimentaryMealController::class, 'analytics'])->name('complimentary.analytics');
    Route::get('/z-report', [App\Http\Controllers\ComplimentaryMealController::class, 'zReport'])->name('zreport.show');
    Route::get('/stock-management', [App\Http\Controllers\StockManagementController::class, 'index'])->name('stock.management');
    Route::post('/stock-management/ingredients/{id}/initialize', [App\Http\Controllers\StockManagementController::class, 'initialize'])->name('stock.initialize');
    Route::post('/stock-management/ingredients/{id}/restock', [App\Http\Controllers\StockManagementController::class, 'restock'])->name('stock.restock');
});

Route::delete('/customer-order/{id}', [App\Http\Controllers\CustomerOrderController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('customer.order.destroy');
Route::post('/customer-order/{id}/cancel', [App\Http\Controllers\CustomerOrderController::class, 'cancelOrder'])
    ->middleware(['auth', 'role:admin'])
    ->name('customer.order.cancel');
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

Route::post('/pos/locale', [\App\Http\Controllers\PosAuthController::class, 'updateLocale'])->name('pos.locale');

Route::get('/set-locale/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    if (in_array($locale, \App\Models\User::SUPPORTED_LOCALES, true)) {
        session()->put('locale', $locale);
        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        return redirect()->back()->withCookie(cookie('saladay_locale', $locale, 60 * 24 * 365, '/', null, false, false));
    }

    return redirect()->back();
})->name('set-locale');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
