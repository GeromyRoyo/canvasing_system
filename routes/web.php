<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CanvassingRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? Auth::user()->role->landingRoute() : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:8,1')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/quotations/{quotation}/document', [PortalController::class, 'downloadDocument'])
        ->name('quotations.document');

    /*
    |--------------------------------------------------------------------------
    | Internal workspace: employees, head and administrator
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:employee,head,admin')->group(function () {
        Route::get('/canvass', [CanvassingRequestController::class, 'canvassIndex'])->name('canvass.index');
        Route::get('/canvassing-requests', [CanvassingRequestController::class, 'index'])->name('canvassing.index');
        Route::get('/canvassing-requests/create', [CanvassingRequestController::class, 'create'])->name('canvassing.create');
        Route::post('/canvassing-requests', [CanvassingRequestController::class, 'store'])->name('canvassing.store');
        Route::get('/canvassing-requests/{canvassingRequest}', [CanvassingRequestController::class, 'show'])->name('canvassing.show');
        Route::get('/canvassing-requests/{canvassingRequest}/edit', [CanvassingRequestController::class, 'edit'])->name('canvassing.edit');
        Route::put('/canvassing-requests/{canvassingRequest}', [CanvassingRequestController::class, 'update'])->name('canvassing.update');
        Route::delete('/canvassing-requests/{canvassingRequest}', [CanvassingRequestController::class, 'destroy'])->name('canvassing.destroy');
        Route::get('/canvassing-requests/{canvassingRequest}/letter', [CanvassingRequestController::class, 'letter'])->name('canvassing.letter');
        Route::get('/canvassing-requests/{canvassingRequest}/letter/pdf', [CanvassingRequestController::class, 'letterPdf'])->name('canvassing.letter.pdf');
        Route::get('/canvassing-requests/{canvassingRequest}/canvassing-sheet', [CanvassingRequestController::class, 'canvassingSheet'])->name('canvassing.sheet');
        Route::get('/canvassing-requests/{canvassingRequest}/canvassing-sheet/pdf', [CanvassingRequestController::class, 'canvassingSheetPdf'])->name('canvassing.sheet.pdf');
        Route::get('/canvassing-requests/{canvassingRequest}/suppliers', [CanvassingRequestController::class, 'selectSuppliers'])->name('canvassing.suppliers');
        Route::post('/canvassing-requests/{canvassingRequest}/suppliers', [CanvassingRequestController::class, 'sendToSuppliers'])->name('canvassing.suppliers.send');
        Route::get('/canvassing-requests/{canvassingRequest}/rfqs/{rfq}/print', [CanvassingRequestController::class, 'rfqPrint'])->name('canvassing.rfq.print');
        Route::get('/canvassing-requests/{canvassingRequest}/rfqs/{rfq}/pdf', [CanvassingRequestController::class, 'rfqPdf'])->name('canvassing.rfq.pdf');
        Route::get('/canvassing-requests/{canvassingRequest}/comparison', [CanvassingRequestController::class, 'comparison'])->name('canvassing.comparison');
        Route::post('/canvassing-requests/{canvassingRequest}/selections', [CanvassingRequestController::class, 'saveSelections'])->name('canvassing.selections.store');
        Route::get('/canvassing-requests/{canvassingRequest}/report', [CanvassingRequestController::class, 'report'])->name('canvassing.report');
        Route::get('/canvassing-requests/{canvassingRequest}/report/pdf', [CanvassingRequestController::class, 'reportPdf'])->name('canvassing.report.pdf');
        Route::get('/canvassing-requests/{canvassingRequest}/report/show-pdf', [CanvassingRequestController::class, 'reportShowPdf'])->name('canvassing.report.showPdf');
        Route::post('/canvassing-requests/{canvassingRequest}/report/submit', [CanvassingRequestController::class, 'submitReport'])->name('canvassing.report.submit');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->whereNumber('supplier')->name('suppliers.show');

        Route::middleware('role:admin')->group(function () {
            Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->whereNumber('supplier')->name('suppliers.edit');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->whereNumber('supplier')->name('suppliers.update');
            Route::post('/suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])->whereNumber('supplier')->name('suppliers.toggle');
            Route::get('/suppliers/{supplier}/products/create', [SupplierController::class, 'createProduct'])->whereNumber('supplier')->name('suppliers.products.create');
            Route::post('/suppliers/{supplier}/products', [SupplierController::class, 'storeProduct'])->whereNumber('supplier')->name('suppliers.products.store');
            Route::get('/suppliers/{supplier}/products/{product}/edit', [SupplierController::class, 'editProduct'])->whereNumber('supplier')->whereNumber('product')->name('suppliers.products.edit');
            Route::put('/suppliers/{supplier}/products/{product}', [SupplierController::class, 'updateProduct'])->whereNumber('supplier')->whereNumber('product')->name('suppliers.products.update');
            Route::delete('/suppliers/{supplier}/products/{product}', [SupplierController::class, 'destroyProduct'])->whereNumber('supplier')->whereNumber('product')->name('suppliers.products.destroy');

            Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
            Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
            Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
            Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
            Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
            Route::post('/admin/users/{user}/toggle', [UserController::class, 'toggle'])->name('admin.users.toggle');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Supplier portal
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:supplier')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/items', [PortalController::class, 'items'])->name('items.index');
        Route::post('/items', [PortalController::class, 'storeItem'])->name('items.store');
        Route::post('/items/{product}/resupply', [PortalController::class, 'resupplyItem'])->whereNumber('product')->name('items.resupply');
        Route::get('/rfqs/{rfq}', [PortalController::class, 'showRfq'])->name('rfq.show');
        Route::get('/rfqs/{rfq}/quotation', [PortalController::class, 'quoteForm'])->name('quote.form');
        Route::post('/rfqs/{rfq}/quotation', [PortalController::class, 'saveQuote'])->name('quote.save');
    });
});
