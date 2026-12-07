<?php

use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\PriceController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CanvassController;
use App\Http\Controllers\CanvassRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeaturedStoreController;
use App\Http\Controllers\Management\AuditLogController;
use App\Http\Controllers\Management\NotificationController;
use App\Http\Controllers\Procurement\AbstractController;
use App\Http\Controllers\Procurement\ApprovalController as WorkflowApprovalController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use App\Http\Controllers\Procurement\PurchaseRequestApprovalController;
use App\Http\Controllers\Procurement\PurchaseRequestController;
use App\Http\Controllers\Procurement\QuotationController;
use App\Http\Controllers\Procurement\ReportController;
use App\Http\Controllers\Procurement\RfqController;
use App\Http\Controllers\Procurement\SupplierController;
use App\Http\Controllers\Vendor\QuotationController as VendorQuotationController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));

/*
|--------------------------------------------------------------------------
| Authentication (no public registration — heads create accounts)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/featured-stores', [FeaturedStoreController::class, 'index'])
        ->name('featured-stores.index');
    Route::get('/featured-stores/nearby', [FeaturedStoreController::class, 'nearby'])
        ->name('featured-stores.nearby');

    /*
    | Procurement — Purchase Requests (Phase 4)
    | Record access is additionally enforced by PurchaseRequestPolicy.
    */
    Route::prefix('purchase-requests')->name('purchase-requests.')->group(function () {
        Route::get('/', [PurchaseRequestController::class, 'index'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_VIEW_ALL.'|'.Permissions::PURCHASE_REQUESTS_VIEW_OWN)
            ->name('index');
        Route::get('/create', [PurchaseRequestController::class, 'create'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_CREATE)
            ->name('create');
        Route::post('/', [PurchaseRequestController::class, 'store'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_CREATE)
            ->name('store');
        Route::get('/{purchase_request}', [PurchaseRequestController::class, 'show'])->name('show');
        Route::get('/{purchase_request}/edit', [PurchaseRequestController::class, 'edit'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_EDIT)
            ->name('edit');
        Route::put('/{purchase_request}', [PurchaseRequestController::class, 'update'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_EDIT)
            ->name('update');
        Route::delete('/{purchase_request}', [PurchaseRequestController::class, 'destroy'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_EDIT)
            ->name('destroy');
        Route::post('/{purchase_request}/submit', [PurchaseRequestController::class, 'submit'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_SUBMIT)
            ->name('submit');
        Route::post('/{purchase_request}/approve', [PurchaseRequestApprovalController::class, 'approve'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_APPROVE)
            ->name('approve');
        Route::post('/{purchase_request}/reject', [PurchaseRequestApprovalController::class, 'reject'])
            ->middleware('permission:'.Permissions::PURCHASE_REQUESTS_APPROVE)
            ->name('reject');
    });

    /*
    | Procurement — Suppliers (Phase 5)
    */
    Route::prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])
            ->middleware('permission:'.Permissions::SUPPLIERS_VIEW)
            ->name('index');
        Route::get('/create', [SupplierController::class, 'create'])
            ->middleware('permission:'.Permissions::SUPPLIERS_CREATE)
            ->name('create');
        Route::post('/', [SupplierController::class, 'store'])
            ->middleware('permission:'.Permissions::SUPPLIERS_CREATE)
            ->name('store');
        Route::get('/documents/{document}', [SupplierController::class, 'downloadDocument'])
            ->middleware('permission:'.Permissions::SUPPLIERS_VIEW)
            ->name('documents.download');
        Route::delete('/documents/{document}', [SupplierController::class, 'destroyDocument'])
            ->middleware('permission:'.Permissions::SUPPLIERS_EDIT)
            ->name('documents.destroy');
        Route::post('/documents/{document}/review', [SupplierController::class, 'reviewDocument'])
            ->middleware('permission:'.Permissions::SUPPLIERS_ACCREDIT)
            ->name('documents.review');
        Route::get('/reviews', [SupplierController::class, 'reviews'])
            ->middleware('permission:'.Permissions::SUPPLIERS_ACCREDIT)
            ->name('reviews');
        Route::get('/{supplier}', [SupplierController::class, 'show'])
            ->middleware('permission:'.Permissions::SUPPLIERS_VIEW)
            ->name('show');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])
            ->middleware('permission:'.Permissions::SUPPLIERS_EDIT)
            ->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])
            ->middleware('permission:'.Permissions::SUPPLIERS_EDIT)
            ->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])
            ->middleware('permission:'.Permissions::SUPPLIERS_EDIT)
            ->name('destroy');
        Route::post('/{supplier}/accredit', [SupplierController::class, 'accredit'])
            ->middleware('permission:'.Permissions::SUPPLIERS_ACCREDIT)
            ->name('accredit');
        Route::post('/{supplier}/status', [SupplierController::class, 'setStatus'])
            ->middleware('permission:'.Permissions::SUPPLIERS_EDIT)
            ->name('status');
    });

    /*
    | Procurement — Request for Quotations (Phase 6)
    */
    Route::prefix('rfqs')->name('rfqs.')->group(function () {
        Route::get('/', [RfqController::class, 'index'])
            ->middleware('permission:'.Permissions::RFQS_VIEW)
            ->name('index');
        Route::get('/create', [RfqController::class, 'create'])
            ->middleware('permission:'.Permissions::RFQS_CREATE)
            ->name('create');
        Route::post('/', [RfqController::class, 'store'])
            ->middleware('permission:'.Permissions::RFQS_CREATE)
            ->name('store');
        Route::get('/{rfq}', [RfqController::class, 'show'])
            ->middleware('permission:'.Permissions::RFQS_VIEW)
            ->name('show');
        Route::get('/{rfq}/edit', [RfqController::class, 'edit'])
            ->middleware('permission:'.Permissions::RFQS_EDIT)
            ->name('edit');
        Route::put('/{rfq}', [RfqController::class, 'update'])
            ->middleware('permission:'.Permissions::RFQS_EDIT)
            ->name('update');
        Route::post('/{rfq}/send', [RfqController::class, 'send'])
            ->middleware('permission:'.Permissions::RFQS_SEND)
            ->name('send');
        Route::post('/{rfq}/close', [RfqController::class, 'close'])
            ->middleware('permission:'.Permissions::RFQS_VIEW)
            ->name('close');
        Route::delete('/{rfq}', [RfqController::class, 'destroy'])
            ->middleware('permission:'.Permissions::RFQS_EDIT)
            ->name('destroy');
        Route::get('/{rfq}/print', [RfqController::class, 'print'])
            ->middleware('permission:'.Permissions::RFQS_VIEW)
            ->name('print');
    });

    /*
    | Procurement — Quotations (Phase 7)
    */
    Route::prefix('quotations')->name('quotations.')->group(function () {
        Route::get('/', [QuotationController::class, 'index'])
            ->middleware('permission:'.Permissions::QUOTATIONS_VIEW)
            ->name('index');
        Route::get('/documents/{document}', [QuotationController::class, 'downloadDocument'])
            ->middleware('permission:'.Permissions::QUOTATIONS_VIEW)
            ->name('documents.download');
        Route::delete('/documents/{document}', [QuotationController::class, 'destroyDocument'])
            ->middleware('permission:'.Permissions::QUOTATIONS_EDIT)
            ->name('documents.destroy');
        Route::get('/rfqs/{rfq}/create', [QuotationController::class, 'create'])
            ->middleware('permission:'.Permissions::QUOTATIONS_CREATE)
            ->name('create');
        Route::post('/rfqs/{rfq}', [QuotationController::class, 'store'])
            ->middleware('permission:'.Permissions::QUOTATIONS_CREATE)
            ->name('store');
        Route::get('/{quotation}', [QuotationController::class, 'show'])
            ->middleware('permission:'.Permissions::QUOTATIONS_VIEW)
            ->name('show');
        Route::get('/{quotation}/edit', [QuotationController::class, 'edit'])
            ->middleware('permission:'.Permissions::QUOTATIONS_EDIT)
            ->name('edit');
        Route::put('/{quotation}', [QuotationController::class, 'update'])
            ->middleware('permission:'.Permissions::QUOTATIONS_EDIT)
            ->name('update');
        Route::post('/{quotation}/submit', [QuotationController::class, 'submit'])
            ->middleware('permission:'.Permissions::QUOTATIONS_SUBMIT)
            ->name('submit');
        Route::delete('/{quotation}', [QuotationController::class, 'destroy'])
            ->middleware('permission:'.Permissions::QUOTATIONS_EDIT)
            ->name('destroy');
    });

    /*
    | Vendor portal — separate interface, restricted to the vendor role.
    */
    Route::prefix('supplier-portal')->name('vendor.')->middleware('spatie_role:vendor')->group(function () {
        Route::get('/', [VendorQuotationController::class, 'dashboard'])->name('dashboard');
        Route::get('/rfqs/{rfq}/quotation/create', [VendorQuotationController::class, 'create'])
            ->name('quotations.create');
        Route::post('/rfqs/{rfq}/quotation', [VendorQuotationController::class, 'store'])
            ->name('quotations.store');
        Route::get('/quotations/{quotation}', [VendorQuotationController::class, 'show'])
            ->name('quotations.show');
        Route::get('/quotations/{quotation}/edit', [VendorQuotationController::class, 'edit'])
            ->name('quotations.edit');
        Route::put('/quotations/{quotation}', [VendorQuotationController::class, 'update'])
            ->name('quotations.update');
        Route::post('/quotations/{quotation}/submit', [VendorQuotationController::class, 'submit'])
            ->name('quotations.submit');
    });

    /*
    | Procurement — Abstract of Canvass (Phase 8)
    */
    Route::prefix('abstracts')->name('abstracts.')->group(function () {
        Route::get('/', [AbstractController::class, 'index'])
            ->middleware('permission:'.Permissions::ABSTRACTS_VIEW)
            ->name('index');
        Route::post('/generate', [AbstractController::class, 'generate'])
            ->middleware('permission:'.Permissions::ABSTRACTS_CREATE)
            ->name('generate');
        Route::get('/{abstract}', [AbstractController::class, 'show'])
            ->middleware('permission:'.Permissions::ABSTRACTS_VIEW)
            ->name('show');
        Route::get('/{abstract}/edit', [AbstractController::class, 'edit'])
            ->middleware('permission:'.Permissions::ABSTRACTS_EDIT)
            ->name('edit');
        Route::put('/{abstract}', [AbstractController::class, 'update'])
            ->middleware('permission:'.Permissions::ABSTRACTS_EDIT)
            ->name('update');
        Route::post('/{abstract}/submit', [AbstractController::class, 'submit'])
            ->middleware('permission:'.Permissions::ABSTRACTS_SUBMIT)
            ->name('submit');
        Route::get('/{abstract}/print', [AbstractController::class, 'print'])
            ->middleware('permission:'.Permissions::ABSTRACTS_VIEW)
            ->name('print');
        Route::delete('/{abstract}', [AbstractController::class, 'destroy'])
            ->middleware('permission:'.Permissions::ABSTRACTS_EDIT)
            ->name('destroy');
    });

    /*
    | Procurement — Approval workflow (Phase 9)
    */
    Route::prefix('workflow-approvals')->name('workflow-approvals.')->group(function () {
        Route::get('/', [WorkflowApprovalController::class, 'index'])
            ->middleware('permission:'.Permissions::APPROVALS_VIEW)
            ->name('index');
        Route::get('/{type}/{id}', [WorkflowApprovalController::class, 'show'])
            ->middleware('permission:'.Permissions::APPROVALS_VIEW)
            ->whereIn('type', ['pr', 'abstract'])
            ->name('show');
        Route::post('/{type}/{id}/decide', [WorkflowApprovalController::class, 'decide'])
            ->middleware('permission:'.Permissions::APPROVALS_DECIDE)
            ->whereIn('type', ['pr', 'abstract'])
            ->name('decide');
    });

    /*
    | Procurement — Purchase Orders (Phase 10)
    */
    Route::prefix('purchase-orders')->name('purchase-orders.')->group(function () {
        Route::get('/', [PurchaseOrderController::class, 'index'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_VIEW)
            ->name('index');
        Route::post('/generate', [PurchaseOrderController::class, 'generate'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_CREATE)
            ->name('generate');
        Route::get('/{purchase_order}', [PurchaseOrderController::class, 'show'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_VIEW)
            ->name('show');
        Route::post('/{purchase_order}/issue', [PurchaseOrderController::class, 'issue'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_CREATE)
            ->name('issue');
        Route::get('/{purchase_order}/print', [PurchaseOrderController::class, 'print'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_PRINT)
            ->name('print');
        Route::get('/{purchase_order}/pdf', [PurchaseOrderController::class, 'pdf'])
            ->middleware('permission:'.Permissions::PURCHASE_ORDERS_PRINT)
            ->name('pdf');
    });

    /*
    | Notifications and append-only audit trail (Phase 11)
    */
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    });

    Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])
            ->middleware('permission:'.Permissions::AUDIT_LOGS_VIEW)
            ->name('index');
        Route::get('/{auditLog}', [AuditLogController::class, 'show'])
            ->middleware('permission:'.Permissions::AUDIT_LOGS_VIEW)
            ->name('show');
    });

    /*
    | Reports and document exports (Phase 12)
    */
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])
            ->middleware('permission:'.Permissions::REPORTS_VIEW)
            ->name('index');
        Route::get('/{type}', [ReportController::class, 'show'])
            ->middleware('permission:'.Permissions::REPORTS_VIEW)
            ->name('show');
        Route::get('/{type}/pdf', [ReportController::class, 'pdf'])
            ->middleware('permission:'.Permissions::REPORTS_VIEW)
            ->name('pdf');
    });

    Route::get('/canvasses', [CanvassController::class, 'index'])->name('canvasses.index');
    Route::get('/canvasses/{canvass}', [CanvassController::class, 'show'])->name('canvasses.show');
    Route::get('/canvasses/{canvass}/print', [CanvassController::class, 'print'])->name('canvasses.print');
    Route::get('/canvasses/{canvass}/file', [CanvassController::class, 'download'])->name('canvasses.file');
    Route::get('/canvasses/{canvass}/preview', [CanvassController::class, 'preview'])->name('canvasses.preview');

    /*
    | Heads ask members to canvass an item at a minimum (target) price.
    | Members see the open requests and can canvass any active item too.
    */
    Route::get('/requests', [CanvassRequestController::class, 'index'])->name('requests.index');

    Route::middleware('role:head')->group(function () {
        Route::get('/requests/create', [CanvassRequestController::class, 'create'])->name('requests.create');
        Route::get('/requests/suggest', [CanvassRequestController::class, 'suggest'])->name('requests.suggest');
        Route::post('/requests', [CanvassRequestController::class, 'store'])->name('requests.store');
        Route::patch('/requests/{canvassRequest}/close', [CanvassRequestController::class, 'close'])->name('requests.close');
        Route::patch('/requests/{canvassRequest}/reopen', [CanvassRequestController::class, 'reopen'])->name('requests.reopen');
    });

    Route::get('/requests/{canvassRequest}', [CanvassRequestController::class, 'show'])
        ->whereNumber('canvassRequest')
        ->name('requests.show');

    /*
    | Members search items, pick nearby stores and build canvass sheets.
    */
    Route::middleware('role:member')->group(function () {
        Route::get('/canvass', [CanvassController::class, 'create'])->name('canvass.create');
        Route::get('/canvass/suggest', [CanvassController::class, 'suggest'])->name('canvass.suggest');
        Route::get('/canvass/results', [CanvassController::class, 'results'])->name('canvass.results');
        Route::get('/canvass/items/{item}', [CanvassController::class, 'item'])->name('canvass.item');
        Route::post('/canvasses', [CanvassController::class, 'store'])->name('canvasses.store');
    });

    /*
    | Heads review the saved files and approve or reject them.
    */
    Route::middleware('role:head')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/approvals/{canvass}', [ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('/approvals/{canvass}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{canvass}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

            Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
            Route::get('stores/create', [StoreController::class, 'create'])->name('stores.create');
            Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
            Route::get('stores/{store}/edit', [StoreController::class, 'edit'])->name('stores.edit');
            Route::put('stores/{store}', [StoreController::class, 'update'])->name('stores.update');
            Route::patch('stores/{store}/toggle', [StoreController::class, 'toggle'])->name('stores.toggle');

            Route::get('items', [ItemController::class, 'index'])->name('items.index');
            Route::get('items/create', [ItemController::class, 'create'])->name('items.create');
            Route::post('items', [ItemController::class, 'store'])->name('items.store');
            Route::get('items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
            Route::put('items/{item}', [ItemController::class, 'update'])->name('items.update');
            Route::patch('items/{item}/toggle', [ItemController::class, 'toggle'])->name('items.toggle');

            Route::get('prices', [PriceController::class, 'index'])->name('prices.index');
            Route::put('prices/{store}', [PriceController::class, 'update'])->name('prices.update');
        });
    });
});
