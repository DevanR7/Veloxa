<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Import Auth Controllers
use App\Http\Controllers\Admin\GoogleAuthController;

// Import Main Controllers
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\PrintTemplateController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DataMigrationController;
use App\Http\Controllers\Admin\GlobalSearchController; // Pastikan ini di-import
use App\Http\Controllers\Admin\BackupController;

// Import Presence Controllers
use App\Http\Controllers\Admin\PresenceScheduleController;
use App\Http\Controllers\Admin\PresenceSessionController;
use App\Http\Controllers\Admin\PresenceLogController;
use App\Http\Controllers\Admin\MyPresenceController;

// Import Human Resources Controllers
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\JobTitleController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EmployeeContractController;

// Import Master Data Controllers
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductSupplierController;
use App\Http\Controllers\Admin\ProductReviewController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ProductHistoryController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientUserController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\StockTransferController;
use App\Http\Controllers\Admin\CostCenterController;

// Import Sales Controllers
use App\Http\Controllers\Admin\SalesOrderController;
use App\Http\Controllers\Admin\SalesQuotationController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\InvoiceReturnController;
use App\Http\Controllers\Admin\ClientOrderReviewController;
use App\Http\Controllers\Admin\OrderChangeRequestController;
use App\Http\Controllers\Admin\InvoiceAdjustmentController;
use App\Http\Controllers\Admin\ChatController;

// Import Purchase Controllers
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\GoodsReceiptNoteController;
use App\Http\Controllers\Admin\PurchaseOrderPaymentController;
use App\Http\Controllers\Admin\PurchaseOrderAdjustmentController;
use App\Http\Controllers\Admin\PurchaseReturnController;
use App\Http\Controllers\Admin\StockOpnameController;
use App\Http\Controllers\Admin\StockCardController;

// Import Finance & Payment Controllers
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\LoanPaymentController;
use App\Http\Controllers\Admin\InvoicePaymentController;
use App\Http\Controllers\Admin\PaymentClearanceController;
use App\Http\Controllers\Admin\BulkInvoicePaymentController;
use App\Http\Controllers\Admin\BulkPurchasePaymentController;
use App\Http\Controllers\Admin\CompanyBankAccountController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ShippingProviderController;
use App\Http\Controllers\Admin\ShippingGatewayController;
use App\Http\Controllers\Admin\TaxController;
use App\Http\Controllers\Admin\EfakturRangeController;
use App\Http\Controllers\Admin\EfakturExportController;
// use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\MidtransController;
use App\Http\Controllers\Admin\InternalTransferController;

// Import Accounting Controllers
use App\Http\Controllers\Admin\ChartOfAccountController;
use App\Http\Controllers\Admin\ManualJournalController;
use App\Http\Controllers\Admin\RecurringJournalController;
use App\Http\Controllers\Admin\GeneralLedgerController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\FixedAssetController;
use App\Http\Controllers\Admin\EquityTransactionController;
use App\Http\Controllers\Admin\BankReconciliationController;
use App\Http\Controllers\Admin\ClosingBookController;
use App\Http\Controllers\Admin\BudgetController;

/*
|--------------------------------------------------------------------------
| Admin Routes
| Prefix: /admin | Name: admin.
|--------------------------------------------------------------------------
*/

// =============================================================================
// 1. AUTHENTICATION & GUEST ROUTES
// =============================================================================
require __DIR__.'/admin-auth.php';

// Google Auth Redirects
Route::middleware('guest')->group(function() {
    Route::get('auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Root Redirect
Route::get('/', function () {
    return auth()->check() ? redirect()->route('admin.dashboard') : redirect()->route('admin.login');
});

// =============================================================================
// 2. PROTECTED ROUTES (Require Login & Verified Email)
// =============================================================================
Route::middleware(['auth'])->group(function () {

    if (app()->isLocal()) {
        Route::get('/playground', function () {
            return Inertia::render('Playground');
        })->name('playground');
    }

    

    // --- GLOBAL SEARCH ---
    Route::get('/global-search', [GlobalSearchController::class, 'search'])->name('global-search');

    // --- LIVE CHAT CENTER ---
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::post('/start-thread', [ChatController::class, 'startThread'])->name('startThread');
        Route::post('/start-internal-thread', [ChatController::class, 'startInternalThread'])->name('startInternalThread');
        Route::post('/upload', [ChatController::class, 'uploadAttachment'])->name('upload');
        Route::get('/{thread}', [ChatController::class, 'show'])->name('show');
        Route::post('/{thread}/messages', [ChatController::class, 'storeMessage'])->name('storeMessage');
        Route::patch('/{thread}/toggle-status', [ChatController::class, 'toggleStatus'])->name('toggleStatus');
    });

    // --- A. DASHBOARD & PROFILE ---
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');

    Route::prefix('dashboard/api')->name('dashboard.api.')->controller(App\Http\Controllers\Admin\DashboardApiController::class)->group(function () {
        Route::get('/alerts', 'getSystemAlerts')->name('alerts');
        Route::get('/finance', 'getFinanceData')->name('finance');
        Route::get('/sales', 'getSalesData')->name('sales');
        Route::get('/invoices', 'getInvoiceData')->name('invoices');
        Route::get('/purchases', 'getPurchaseData')->name('purchases');
        Route::get('/inventory', 'getInventoryData')->name('inventory');
        Route::get('/drilldown', 'getDrilldownData')->name('drilldown');
    });

    Route::controller(App\Http\Controllers\Admin\SalesTargetController::class)->group(function () {
        Route::get('/settings/sales-targets', 'index')->name('sales-targets.index');
        Route::post('/settings/sales-targets', 'store')->name('sales-targets.store');
    });
    
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::put('/profile/password', 'updatePassword')->name('profile.password.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

    // --- B. MASTER DATA ---
    
    // 1. Products & Inventory
    Route::prefix('products')->name('products.')->controller(ProductController::class)->group(function () {
        Route::get('/{product}/print-barcode', 'printBarcode')->name('print-barcode'); // TAMBAHKAN INI
        Route::patch('/{id}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{id}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::patch('/{product}/toggle-status', 'toggleStatus')->name('toggle-status');
        Route::delete('/images/{image}', 'deleteGalleryImage')->name('images.destroy');
        Route::post('/images/{image}/primary', 'setPrimaryGalleryImage')->name('images.primary');
    });
    Route::resource('products', ProductController::class);

    // Product Reviews
    Route::get('product-reviews', [ProductReviewController::class, 'index'])->name('product-reviews.index');
    Route::get('product-reviews/create', [ProductReviewController::class, 'create'])->name('product-reviews.create');
    Route::post('product-reviews', [ProductReviewController::class, 'store'])->name('product-reviews.store');
    Route::get('product-reviews/{productReview}/edit', [ProductReviewController::class, 'edit'])->name('product-reviews.edit');
    Route::put('product-reviews/{productReview}', [ProductReviewController::class, 'update'])->name('product-reviews.update');
    Route::patch('product-reviews/{productReview}/toggle-visibility', [ProductReviewController::class, 'toggleVisibility'])->name('product-reviews.toggle-visibility');
    Route::delete('product-reviews/{productReview}', [ProductReviewController::class, 'destroy'])->name('product-reviews.destroy');

    // Routes untuk manajemen supplier per produk (Multi-Supplier)
    Route::prefix('products/{product}/suppliers')->name('products.suppliers.')->group(function () {
        Route::post('/', [ProductSupplierController::class, 'store'])->name('store');
        Route::put('/{productSupplier}', [ProductSupplierController::class, 'update'])->name('update');
        Route::delete('/{productSupplier}', [ProductSupplierController::class, 'destroy'])->name('destroy');
        Route::post('/{productSupplier}/set-primary', [ProductSupplierController::class, 'setPrimary'])->name('set-primary');
    });
    
    Route::get('/reports/product-history', [ProductHistoryController::class, 'index'])->name('reports.product-history');
    Route::get('/reports/stock-card', [StockCardController::class, 'index'])->name('reports.stock-card');
    
    // Categories
    Route::prefix('categories')->name('categories.')->controller(CategoryController::class)->group(function () {
        Route::patch('/{category}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{category}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::patch('/{category}/toggle-status', 'toggleStatus')->name('toggle-status');
    });
    Route::resource('categories', CategoryController::class);

    // Brands
    Route::prefix('brands')->name('brands.')->controller(BrandController::class)->group(function () {
        Route::patch('/{brand}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{brand}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::patch('/{brand}/toggle-status', 'toggleStatus')->name('toggle-status');
    });
    Route::resource('brands', BrandController::class)->except(['show']);
    
    // Units
    Route::prefix('units')->name('units.')->controller(UnitController::class)->group(function () {
        Route::patch('/{unit}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{unit}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::delete('/{unit}/force-delete-alias', 'forceDelete')->name('force-delete')->withTrashed();
    });
    Route::resource('units', UnitController::class)->except(['show']);

    // Stock Opname
    Route::prefix('stock-opnames')->name('stock-opnames.')->controller(StockOpnameController::class)->group(function() {
        Route::get('/worksheet', 'printWorksheet')->name('worksheet');
        Route::post('/reorganize', 'reorganizeNumbers')->name('reorganize');
        Route::post('/{stockOpname}/request-approval', 'requestApproval')->name('requestApproval');
        Route::post('/{stockOpname}/approve', 'approve')->name('approve');
        Route::post('/{stockOpname}/reject', 'reject')->name('reject');
        Route::post('/{stockOpname}/revert', 'revertToDraft')->name('revert');
        Route::delete('/{stockOpname}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('stock-opnames', StockOpnameController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

    // 2. Clients
    Route::prefix('clients')->name('clients.')->controller(ClientController::class)->group(function () {
        Route::patch('/{client}/approve', 'approve')->name('approve');
        Route::patch('/{client}/lock', 'lock')->name('lock');
        Route::patch('/{client}/unlock', 'unlock')->name('unlock');
        Route::patch('/{client}/restore', 'restore')->name('restore')->withTrashed();
        Route::get('/{client}/tab-content', 'getTabContent')->name('tab-content');
        Route::post('/{client}/refund-deposit', 'refundDeposit')->name('refund-deposit');
        Route::post('/{client}/toggle-active', 'toggleActive')->name('toggle-active');
        Route::post('/toggle-registration', 'toggleRegistration')->name('toggle-registration');
    });
    Route::resource('clients', ClientController::class);

    Route::patch('client-users/{client_user}/toggle-lock', [ClientUserController::class, 'toggleLock'])->name('client-users.toggle-lock');
    Route::resource('client-users', ClientUserController::class)->except(['show']);

    // 3. Suppliers
    Route::patch('suppliers/{supplier}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore')->withTrashed();
    Route::get('suppliers/{supplier}/tab-content', [SupplierController::class, 'getTabContent'])->name('suppliers.tab-content');
    Route::resource('suppliers', SupplierController::class);

    // 4. Announcements
    Route::prefix('announcements')->name('announcements.')->controller(AnnouncementController::class)->group(function(){
        Route::patch('/{announcement}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{announcement}/force-delete', 'forceDelete')->name('force-delete')->withTrashed();
        Route::delete('/{announcement}/forceDelete', 'forceDelete')->name('forceDelete')->withTrashed();
    });
    Route::resource('announcements', AnnouncementController::class);

    // --- C. SALES MODULE (PENJUALAN) ---

    // 0. Sales Quotations
    Route::prefix('sales-quotations')->name('sales-quotations.')->controller(SalesQuotationController::class)->group(function () {
        Route::post('/reorganize', 'reorganizeNumbers')->name('reorganize');
        Route::get('/predict-number', 'predictNumber')->name('predict-number');
        Route::post('/{quotation}/submit-internal', 'submitInternalApproval')->name('submit-internal');
        Route::post('/{quotation}/approve-internal', 'approveInternal')->name('approve-internal');
        Route::post('/{quotation}/post-to-client', 'postToClient')->name('post-to-client');
        Route::post('/{quotation}/revert-draft', 'revertToDraft')->name('revert-draft');
        Route::post('/{quotation}/convert', 'convertToOrder')->name('convert');
        Route::post('/{quotation}/approve', 'approve')->name('approve');
        Route::post('/{quotation}/reject', 'reject')->name('reject');
        Route::post('/{quotation}/reject-revision', 'rejectRevision')->name('reject-revision');
        Route::post('/{quotation}/reconcile-revision', 'reconcileRevision')->name('reconcile-revision');
        Route::post('/{quotation}/cancel', 'cancelQuotation')->name('cancel');
        Route::delete('/{quotation}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::get('/{quotation}/print', 'print')->name('print');
        Route::post('/{quotation}/send-email', 'sendEmail')->name('send-email');
    });
    Route::resource('sales-quotations', SalesQuotationController::class);

    // 1. Sales Orders (Input by Sales/Admin)
    Route::prefix('sales-orders')->name('sales-orders.')->controller(SalesOrderController::class)->group(function () {
        Route::get('/predict-number', 'predictNumber')->name('predict-number');
        Route::post('/{order}/submit', 'submitOrder')->name('submit');
        Route::post('/{order}/revert-draft', 'revertToDraft')->name('revert-draft');
        Route::post('/{order}/approve', 'approve')->name('approve');
        Route::post('/{order}/unapprove', 'unapprove')->name('unapprove');
        Route::delete('/{order}/cancel', 'cancel')->name('cancel');
        Route::delete('/{order}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::get('/{order}/print', 'printOrder')->name('print');
    });
    Route::resource('sales-orders', SalesOrderController::class)->parameters(['sales-orders' => 'order'])->except(['destroy']);
    
    // 2. Client Order Reviews (Orders from Client Portal)
    Route::prefix('client-order-reviews')->name('client-order-reviews.')->controller(ClientOrderReviewController::class)->group(function() {
        Route::get('/', 'index')->name('index'); 
        // FIX: Ubah {order} menjadi parameter biasa agar kita panggil manual via findOrFail
        Route::get('/{id}', 'show')->name('show'); 
        Route::get('/{id}/edit', 'edit')->name('edit'); 
        Route::put('/{id}', 'update')->name('update'); 
        Route::post('/{id}/approve', 'approve')->name('approve'); 
        Route::post('/{id}/process-to-invoice', 'processToInvoice')->name('processToInvoice');
        Route::post('/{id}/reject', 'reject')->name('reject'); 
        Route::post('/{id}/request-revision', 'requestRevision')->name('requestRevision'); 
    });

    // 3. Order Change Requests (Ajuan Perubahan oleh Client)
    Route::prefix('order-change-requests')->name('order-change-requests.')->controller(OrderChangeRequestController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::get('/{changeRequest}', 'show')->name('show');
        Route::post('/{changeRequest}/process', 'process')->name('process');
        Route::post('/{changeRequest}/reconcile', 'reconcile')->name('reconcile');
    });

    // 4. Invoices
    Route::prefix('invoices')->name('invoices.')->controller(InvoiceController::class)->group(function(){
        Route::post('/reorganize', 'reorganizeNumbers')->name('reorganize');
        Route::post('/bulk-print', 'bulkDownloadPdf')->name('bulk-print');
        Route::get('/predict-number', 'predictNumber')->name('predict-number');
        Route::get('/create/from-order/{order}', 'createFromOrder')->name('createFromOrder');
        Route::patch('/{invoice}/update-coly', 'updateColy')->name('update-coly');

        Route::post('/{invoice}/confirm', 'confirm')->name('confirm');
        
        Route::get('/{invoice}/download', 'downloadPDF')->name('pdf'); 
        Route::get('/{invoice}/surat-jalan', 'downloadSuratJalan')->name('surat-jalan'); 
        
        Route::post('/{invoice}/request-approval', 'requestApproval')->name('requestApproval');
        Route::post('/{invoice}/cancel-approval', 'cancelApproval')->name('cancelApproval');
        Route::post('/{invoice}/reject-approval', 'rejectApproval')->name('rejectApproval');
        
        Route::post('/{invoice}/refund', 'processRefund')->name('refund');
        Route::patch('/{invoice}/update-delivery-status', 'updateDeliveryStatus')->name('update-delivery-status');
        Route::delete('/{invoice}/refunds/{encoded_journal_id}', 'cancelRefund')->name('cancel-refund');
        
        Route::post('/{invoice}/get-snap-token', 'getSnapToken')->name('get-snap-token');
        
        Route::post('/{invoice}/reset-token', 'resetToken')->name('reset-token');
        Route::post('/{invoice}/sync-gateway', [MidtransController::class, 'syncGatewayStatus'])->name('sync-gateway');
        Route::delete('/{invoice}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::post('/{invoice}/send-email', 'sendEmail')->name('send-email');
    });
    Route::get('invoices/{invoice}/tab/{tab}', [InvoiceController::class, 'getTab'])->name('invoices.tab');
    Route::resource('invoices', InvoiceController::class);
    
    // Surat Jalan / Delivery Orders
    Route::patch('delivery-orders/{id}/status', [App\Http\Controllers\Admin\DeliveryOrderController::class, 'updateStatus'])->name('delivery-orders.update-status');
    Route::get('delivery-orders/{id}/print', [App\Http\Controllers\Admin\DeliveryOrderController::class, 'print'])->name('delivery-orders.print');
    Route::resource('delivery-orders', App\Http\Controllers\Admin\DeliveryOrderController::class);
    
    // 5. Invoice Adjustments
    Route::prefix('invoice-adjustments')->name('invoice-adjustments.')->controller(InvoiceAdjustmentController::class)->group(function () {
        Route::get('/', 'index')->name('index'); // Ganti create menjadi index
        Route::get('/create-manual/{invoice}', 'createManual')->name('create.manual');
        Route::post('/store-manual', 'storeManual')->name('store.manual');
        Route::get('/create-auto/{invoice}', 'createAuto')->name('create.auto');
        Route::post('/store-auto/{invoice}', 'storeAuto')->name('store.auto');
        Route::delete('/{invoiceAdjustment}', 'destroy')->name('destroy');
    });

    // 6. Sales Returns
    Route::prefix('invoice-returns')->name('invoice-returns.')->controller(InvoiceReturnController::class)->group(function(){
        Route::post('/{invoiceReturn}/request-approval', 'requestApproval')->name('requestApproval');
        Route::post('/{invoiceReturn}/approve', 'approve')->name('approve');
        Route::post('/{invoiceReturn}/deny', 'deny')->name('deny');
        Route::post('/{invoiceReturn}/revoke', 'revokeApproval')->name('revoke');
        Route::post('/{invoiceReturn}/post', 'post')->name('post');
        Route::post('/{invoiceReturn}/restore', 'restore')->name('restore');
        Route::delete('/{invoiceReturn}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('invoice-returns', InvoiceReturnController::class)->withTrashed(['show']);


    // --- D. PURCHASING MODULE (PEMBELIAN) ---

    // 1. Purchase Orders
    Route::prefix('purchase-orders')->name('purchase-orders.')->controller(PurchaseOrderController::class)->group(function(){
        Route::delete('/{purchaseOrder}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::post('/{purchaseOrder}/receive', 'receive')->name('receive');
        Route::patch('/{purchaseOrder}/mark-ordered', 'markAsOrdered')->name('mark-ordered');
        Route::post('/{purchaseOrder}/mark-as-paid', 'markAsPaid')->name('markAsPaid');
        Route::post('/{purchaseOrder}/add-supplier-invoice', 'addSupplierInvoice')->name('addSupplierInvoice');
        Route::get('/{purchaseOrder}/download-pdf', 'downloadPDF')->name('pdf');
        Route::get('/{purchaseOrder}/print', 'printPO')->name('print');
        Route::post('/{purchaseOrder}/refund', 'processRefund')->name('refund');
        Route::delete('/{purchaseOrder}/refunds/{encoded_journal_id}', 'cancelRefund')->name('cancel-refund');
    });
    Route::resource('purchase-orders', PurchaseOrderController::class);

    // 1b. Goods Receipt Notes (GRN)
    Route::prefix('goods-receipt-notes')->name('goods-receipt-notes.')->controller(GoodsReceiptNoteController::class)->group(function () {
        Route::get('/api/pending-po-items/{po_id}', 'getPendingPoItems')->name('pending-po-items');
        Route::post('/{grn}/approve', 'approve')->name('approve');
        Route::delete('/{grn}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('goods-receipt-notes', GoodsReceiptNoteController::class);
    
    // 2. Purchase Order Payment (Internal Outgoing)
    // Route::post('/purchase-orders/{purchaseOrder}/payments', [PurchaseOrderPaymentController::class, 'store'])->name('purchase-orders.payments.store'); // Consolidated to BulkPurchasePaymentController@store
    Route::delete('/purchase-order-payments/{payment}', [PurchaseOrderPaymentController::class, 'destroy'])->name('purchase-orders.payments.destroy');

    Route::prefix('stock-transfers')->name('stock-transfers.')->controller(StockTransferController::class)->group(function () {
        Route::post('/{id}/submit', 'submitForApproval')->name('submit');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/revert-draft', 'revertToDraft')->name('revertDraft');
        Route::post('/{id}/send', 'send')->name('send');
        Route::post('/{id}/receive', 'receive')->name('receive');
        Route::post('/{id}/process-return', 'processReturn')->name('processReturn');
        Route::post('/{id}/create-replacement', 'createReplacement')->name('createReplacement');
        Route::post('/{id}/create-return', 'createReturn')->name('createReturn');
        Route::post('/reorganize', 'reorganizeNumbers')->name('reorganize');
        Route::delete('/{id}/cancel', 'cancel')->name('cancel');
        Route::delete('/{id}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('stock-transfers', StockTransferController::class)->except(['destroy']);
    
    // 3. Purchase Adjustments
    Route::prefix('purchase-order-adjustments')->name('purchase-order-adjustments.')->controller(PurchaseOrderAdjustmentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create-manual/{purchaseOrder}', 'createManual')->name('create.manual');
        Route::post('/store-manual', 'storeManual')->name('store.manual');
        Route::get('/create-auto/{purchaseOrder}', 'createAuto')->name('create.auto');
        Route::post('/store-auto/{purchaseOrder}', 'storeAuto')->name('store.auto');
        Route::delete('/{purchaseOrderAdjustment}', 'destroy')->name('destroy');
    });

    // 4. Purchase Returns
    Route::prefix('purchase-returns')->name('purchase-returns.')->controller(PurchaseReturnController::class)->group(function(){
        Route::delete('/{purchaseReturn}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('purchase-returns', PurchaseReturnController::class);


    // --- E. FINANCE MODULE (KEUANGAN) ---

    // 1. Payment Clearance (Persetujuan Pembayaran Pending)
    Route::prefix('payment-clearance')->name('payment-clearance.')->controller(PaymentClearanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/invoice-payments/{payment}/approve', 'approveInvoicePayment')->name('invoice-payments.approve');
        Route::post('/invoice-payments/{payment}/reject', 'rejectInvoicePayment')->name('invoice-payments.reject');
        Route::post('/purchase/{purchaseOrderPayment}/approve', 'approvePurchasePayment')->name('purchase.approve');
        Route::post('/purchase/{purchaseOrderPayment}/reject', 'rejectPurchasePayment')->name('purchase.reject');
        Route::post('/bulk-payments/{bulkInvoicePayment}/approve', 'approveBulkPayment')->name('bulk-payments.approve');
        Route::post('/bulk-payments/{bulkInvoicePayment}/reject', 'rejectBulkPayment')->name('bulk-payments.reject');
    });

    // 2. Bulk Invoice Payment (Penerimaan Massal)
    Route::prefix('bulk-invoice-payments')->name('bulk-invoice-payments.')->controller(BulkInvoicePaymentController::class)->group(function () {
        Route::get('/', 'index')->name('index'); 
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{bulkInvoicePayment}', 'show')->name('show');
        Route::get('/{bulkInvoicePayment}/details-api', 'getDetailsApi')->name('details-api');
        Route::get('/get-unpaid-invoices/{client}', 'getUnpaidInvoicesApi')->name('get-unpaid-invoices'); 
        Route::delete('/{bulkInvoicePayment}', 'destroy')->name('destroy');
        Route::delete('/{bulkInvoicePayment}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::post('/generate-gateway', 'generateGatewayLink')->name('generate-gateway');
        Route::post('/{bulkInvoicePayment}/sync-gateway', [MidtransController::class, 'syncBulkGatewayStatus'])->name('sync-gateway');
    });

    // 3. Bulk Purchase Payment (Pembayaran Massal ke Supplier)
    Route::prefix('bulk-purchase-payments')->name('bulk-purchase-payments.')->controller(BulkPurchasePaymentController::class)->group(function () {
        Route::get('/', 'index')->name('index'); 
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{bulkPayment}', 'show')->name('show'); 
        Route::get('/{bulkPayment}/details-api', 'getDetailsApi')->name('details-api');
        Route::delete('/{bulkPayment}', 'destroy')->name('destroy'); 
        Route::delete('/{bulkPayment}/force-delete', 'forceDestroy')->name('forceDelete');
    });

    // 4. Single Payments (Manual Input by Admin/Sales)
    Route::prefix('payments')->name('payments.')->controller(InvoicePaymentController::class)->group(function() {
        Route::delete('/{payment}', 'destroy')->name('destroy');
        Route::post('/{payment}/approve', 'approve')->name('approve'); 
        Route::post('/{payment}/reject', 'reject')->name('reject');
    });
    Route::post('/invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])->name('payments.store');
    Route::post('/invoices/{invoice}/generate-gateway', [InvoicePaymentController::class, 'generateGatewayLink'])->name('invoices.generate-gateway');

    // 5. Expenses (Pengeluaran Operasional)
    Route::prefix('expenses')->name('expenses.')->controller(ExpenseController::class)->group(function() {
        Route::post('/{expense}/request-approval', 'requestApproval')->name('requestApproval');
        Route::post('/{expense}/reject-approval', 'rejectApproval')->name('rejectApproval');
        Route::post('/{expense}/confirm', 'confirm')->name('confirm');
        Route::delete('/{expense}/cancel', 'cancel')->name('cancel');
        Route::delete('/{expense}/force-delete', 'forceDestroy')->name('forceDelete');
        Route::get('/{expense}/pdf', 'exportPdf')->name('pdf');
    });
    Route::resource('expenses', ExpenseController::class);

    // 6. Loans (Pinjaman)
    // 6. Loans (Pinjaman)
    Route::resource('loans', LoanController::class);
    Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
    Route::post('/loans/{loan}/submit', [LoanController::class, 'submit'])->name('loans.submit');
    Route::delete('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->name('loans.cancel');
    Route::delete('/loans/{loan}/force-delete', [LoanController::class, 'forceDelete'])->name('loans.forceDelete');
    
    Route::prefix('loans/{loan}/payments')->name('loan-payments.')->controller(LoanPaymentController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::delete('{payment}', 'destroy')->name('destroy');
    });

    Route::prefix('internal-transfers')->name('internal-transfers.')->controller(InternalTransferController::class)->group(function() {
        Route::delete('/{internalTransfer}/force-delete', 'forceDestroy')->name('forceDelete');
    });
    Route::resource('internal-transfers', InternalTransferController::class);


    // --- F. ACCOUNTING MODULE (AKUNTANSI) ---

    // 1. Chart of Accounts
    Route::resource('chart-of-accounts', ChartOfAccountController::class)->except(['show']);

    // 2. Manual Journals
    Route::delete('manual-journals/{manualJournal}/force-delete', [ManualJournalController::class, 'forceDestroy'])->name('manual-journals.forceDelete');
    Route::resource('manual-journals', ManualJournalController::class)->except(['show']);
    Route::get('manual-journals/{manualJournal}', [ManualJournalController::class, 'show'])->name('manual-journals.show');

    // 2.5 Recurring Journals
    Route::patch('recurring-journals/{recurring_journal}/toggle-status', [RecurringJournalController::class, 'toggleStatus'])->name('recurring-journals.toggleStatus');
    Route::resource('recurring-journals', RecurringJournalController::class);
    Route::post('recurring-journals/logs/{log}/post', [RecurringJournalController::class, 'postLog'])->name('recurring-journals.postLog');

    // 3. Fixed Assets
    Route::prefix('fixed-assets')->name('fixed-assets.')->group(function () {
        Route::prefix('depreciation')->name('depreciation.')->controller(\App\Http\Controllers\Admin\AssetDepreciationController::class)->group(function () {
            Route::get('/review', 'review')->name('review');
            Route::post('/run', 'run')->name('run');
        });
        
        Route::get('/{asset}/depreciation-history', [\App\Http\Controllers\Admin\AssetDepreciationController::class, 'showHistory'])->name('depreciation.history');
        Route::post('/{asset}/dispose', [\App\Http\Controllers\Admin\AssetDepreciationController::class, 'dispose'])->name('dispose');
    });
    Route::resource('fixed-assets', FixedAssetController::class);

    // 4. Equity Transactions
    Route::resource('equity-transactions', EquityTransactionController::class);

    // 5. Bank Reconciliation
    Route::resource('bank-reconciliations', BankReconciliationController::class)->except(['edit']);

    // 6. Closing Book
    Route::get('/closing-book', [ClosingBookController::class, 'index'])->name('closing-book.index');
    Route::post('/closing-book', [ClosingBookController::class, 'store'])->name('closing-book.store');

    // 7. Budgets
    Route::prefix('budgets')->name('budgets.')->controller(BudgetController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
    });

    // 7. Financial Reports
    // File: routes/admin.php (Tetap seperti ini, tidak perlu diubah, sudah sangat aman)

    Route::prefix('reports')->name('reports.')->group(function() {
        Route::get('/', [ReportController::class, 'index'])->name('index'); 
        Route::get('/print-pdf', [ReportController::class, 'printPDF'])->name('pdf');
        
        Route::get('/general-ledger', [GeneralLedgerController::class, 'index'])->name('general-ledger');
        Route::get('/general-ledger/pdf', [GeneralLedgerController::class, 'exportPdf'])->name('general-ledger.pdf');
    
        Route::get('/aging-schedule', [ReportController::class, 'agingSchedule'])->name('aging-schedule');
        Route::get('/aging-schedule/pdf', [ReportController::class, 'exportAgingPdf'])->name('aging-schedule.pdf');
    
        // Asumsi route existing untuk produk
        Route::get('/product-history', [ProductHistoryController::class, 'index'])->name('product-history');
        Route::get('/stock-card', [StockCardController::class, 'index'])->name('stock-card');
    });

    // --- G. SETTINGS, HR & SYSTEM ---
    
    // --- HUMAN RESOURCES (HR) ---
    Route::patch('departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])->name('departments.toggle-status');
    Route::resource('departments', DepartmentController::class);
    Route::patch('job-titles/{job_title}/toggle-status', [JobTitleController::class, 'toggleStatus'])->name('job-titles.toggle-status');
    Route::resource('job-titles', JobTitleController::class);
    Route::post('employees/{employee}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
    Route::put('employees/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('employees.update-status');
    Route::resource('employees', EmployeeController::class);
    Route::prefix('employee-contracts')->name('employee-contracts.')->controller(EmployeeContractController::class)->group(function () {
        Route::get('/generate-number', 'generateNumber')->name('generate-number');
        Route::patch('/{employee_contract}/submit', 'submit')->name('submit');
        Route::patch('/{employee_contract}/approve', 'approve')->name('approve');
        Route::patch('/{employee_contract}/reject', 'reject')->name('reject');
        Route::patch('/{employee_contract}/revert-to-draft', 'revertToDraft')->name('revert-to-draft');

        Route::post('/{employee_contract}/renew', 'renew')->name('renew');
        Route::post('/{employee_contract}/addendum', 'createAddendum')->name('addendum');
        Route::patch('/{id}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{id}/force-delete', 'forceDestroy')->name('force-delete')->withTrashed();
    });
    Route::resource('employee-contracts', EmployeeContractController::class);

    // --- PRESENCE (PRESENSI) ---
    Route::resource('presence-schedules', PresenceScheduleController::class)->except(['show']);
    Route::resource('presence-sessions', PresenceSessionController::class)->except(['show']);
    Route::patch('presence-logs/{presence_log}/cancel', [PresenceLogController::class, 'cancel'])->name('presence-logs.cancel');
    Route::resource('presence-logs', PresenceLogController::class)->except(['show']);
    Route::get('my-presence', [MyPresenceController::class, 'index'])->name('my-presence.index');
    Route::post('my-presence', [MyPresenceController::class, 'store'])->name('my-presence.store');

    // --- SETTINGS, SYSTEM & BRANCHES ---
    Route::prefix('settings')->name('settings.')->controller(SettingController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::get('/edit', 'edit')->name('edit'); 
        Route::match(['put', 'post'], '/', 'update')->name('update'); 
    });

    // --- PRINT TEMPLATES (MODULAR DOCUMENT LAYOUT CONFIGURATOR) ---
    Route::prefix('print-templates')->name('print-templates.')->controller(PrintTemplateController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::match(['GET', 'POST'], '/preview/{print_template?}', 'preview')->name('preview');
        Route::get('/{print_template}/edit', 'edit')->name('edit');
        Route::put('/{print_template}', 'update')->name('update');
        Route::delete('/{print_template}', 'destroy')->name('destroy');
        Route::post('/{print_template}/set-default', 'setDefault')->name('set-default');
        Route::post('/{print_template}/reset-default', 'resetDefault')->name('reset-default');
        Route::post('/upload-asset', 'uploadAsset')->name('upload-asset');
        Route::post('/paper-sizes', 'storePaperSize')->name('paper-sizes.store');
        Route::delete('/paper-sizes/{id}', 'destroyPaperSize')->name('paper-sizes.destroy');
    });

    // --- MASTER DATA COST CENTER ---
    Route::prefix('cost-centers')->name('cost-centers.')->controller(CostCenterController::class)->group(function () {
        Route::patch('/{id}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{id}/force-delete', 'forceDelete')->name('force-delete')->withTrashed();
        Route::delete('/{id}/forceDelete', 'forceDelete')->name('forceDelete')->withTrashed();
    });
    Route::resource('cost-centers', CostCenterController::class)->except(['show']);

    // --- COMPANY GALLERY ---
    Route::prefix('company-gallery')->name('company-gallery.')->controller(\App\Http\Controllers\Admin\CompanyGalleryController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/{gallery}/toggle-status', 'toggleStatus')->name('toggle-status');
        Route::delete('/{gallery}', 'destroy')->name('destroy');
    });

    // DAFTARKAN ROUTE BRANCH DI SINI
    Route::prefix('branches')->name('branches.')->controller(BranchController::class)->group(function () {
        Route::patch('/{id}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{id}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::delete('/{id}/force-delete-alias', 'forceDelete')->name('force-delete')->withTrashed();
    });

    Route::resource('branches', BranchController::class)->except(['show']);
    
    // 2. Users & Roles
    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function() {
        Route::patch('/{user}/approve', 'approve')->name('approve');
        Route::patch('/{user}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{user}/archive', 'archive')->name('archive');
        Route::delete('/{id}/force-delete', 'forceDelete')->name('force-delete')->withTrashed();
        Route::delete('/{id}/forceDelete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::patch('/{user}/toggle-lock', 'toggleLock')->name('toggle-lock');
        Route::post('/toggle-registration', 'toggleRegistration')->name('toggle-registration');
    });
    
    Route::resource('users', UserController::class)->except(['destroy']);
    Route::resource('roles', RoleController::class)->except(['show']);
    
    // 3. Finance Master Data
    Route::prefix('company-bank-accounts')->name('company-bank-accounts.')->controller(CompanyBankAccountController::class)->group(function () {
        Route::patch('/{id}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{id}/force-delete', 'forceDelete')->name('forceDelete')->withTrashed();
        Route::delete('/{id}/force-delete-alias', 'forceDelete')->name('force-delete')->withTrashed();
    });
    Route::resource('company-bank-accounts', CompanyBankAccountController::class)->except(['show']);

    // Route::prefix('currencies')->name('currencies.')->controller(CurrencyController::class)->group(function () {
    //     Route::patch('/{currency}/set-base', 'setBase')->name('set-base');
    //     Route::patch('/{currency}/toggle-status', 'toggleStatus')->name('toggle-status');
    // });
    // Route::resource('currencies', CurrencyController::class)->except(['show']);

    // Taxes
    Route::prefix('taxes')->name('taxes.')->controller(TaxController::class)->group(function () {
        Route::patch('/{tax}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{tax}/force-delete', 'forceDelete')->name('force-delete')->withTrashed();
        Route::delete('/{tax}/forceDelete', 'forceDelete')->name('forceDelete')->withTrashed();
    });
    Route::resource('taxes', TaxController::class)->except(['show']);

    // e-Faktur
    Route::resource('efaktur-ranges', EfakturRangeController::class)->except(['show']);
    
    Route::prefix('efaktur-export')->name('efaktur-export.')->controller(EfakturExportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'export')->name('export');
    });

    // Payment Methods
    Route::prefix('payment-methods')->name('payment-methods.')->group(function () {
        Route::patch('{id}/restore', [PaymentMethodController::class, 'restore'])->name('restore');
        Route::delete('{id}/force-delete', [PaymentMethodController::class, 'forceDelete'])->name('force-delete');
    });
    Route::resource('payment-methods', PaymentMethodController::class);

    // Shipping Providers
    Route::prefix('shipping-providers')->name('shipping-providers.')->group(function () {
        Route::patch('{id}/restore', [ShippingProviderController::class, 'restore'])->name('restore');
        Route::delete('{id}/force-delete', [ShippingProviderController::class, 'forceDelete'])->name('force-delete');
        Route::patch('{id}/toggle-status', [ShippingProviderController::class, 'toggleStatus'])->name('toggle-status');
    });
    Route::resource('shipping-providers', ShippingProviderController::class);

    // Shipping Gateway Operations
    Route::prefix('shipping')->name('shipping.')->group(function () {
        Route::post('check-rates', [ShippingGatewayController::class, 'checkRates'])->name('check-rates');
        Route::get('provinces', [ShippingGatewayController::class, 'getProvinces'])->name('provinces');
        Route::get('cities', [ShippingGatewayController::class, 'getCities'])->name('cities');
        Route::get('districts', [ShippingGatewayController::class, 'getDistricts'])->name('districts');
        Route::get('subdistricts', [ShippingGatewayController::class, 'getSubdistricts'])->name('subdistricts');
    });

    Route::prefix('delivery-orders/{id}')->name('delivery-orders.')->group(function () {
        Route::post('request-pickup', [ShippingGatewayController::class, 'requestPickup'])->name('request-pickup');
        Route::post('track', [ShippingGatewayController::class, 'track'])->name('track');
        Route::post('cancel-shipment', [ShippingGatewayController::class, 'cancelShipment'])->name('cancel-shipment');
    });

    // 4. Data Migration
    Route::prefix('migration')->name('migration.')->controller(DataMigrationController::class)->group(function() {
        Route::get('/', 'index')->name('index');
        Route::post('/upload-preview', 'uploadPreview')->name('upload-preview');
        Route::post('/process-chunk', 'processChunk')->name('process-chunk');
        Route::post('/cancel', 'cancelImport')->name('cancel');
        Route::post('/products', 'importProducts')->name('import-products');
        Route::post('/clients', 'importClients')->name('import-clients');
        Route::get('/template/{type}', 'downloadTemplate')->name('template');
    });
    
    // 5. Audit Logs
    Route::get('/system/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    
    // 6. Database Backups
    Route::prefix('system/backups')->name('backups.')->controller(BackupController::class)->middleware('permission:manage-backups')->group(function() {
        Route::get('/', 'index')->name('index');
        Route::post('/create', 'create')->name('create');
        Route::get('/download', 'download')->name('download');
        Route::delete('/delete', 'delete')->name('delete');
    });
    
    // --- H. INTERNAL API HELPERS (AJAX) ---
    // API Announcements untuk Notifikasi Lonceng Admin
    // API Announcements untuk Notifikasi Lonceng Admin
    Route::get('/api/announcements', function () {
        // PERBAIKAN: Ambil yang bertipe 'internal', bukan 'broadcast'
        $announcements = \App\Models\Announcement::where('is_active', true)
            ->where('type', 'internal')
            ->orderBy('created_at', 'desc')
            ->take(10) // Tampilkan 10 terbaru
            ->get()
            ->map(function ($item) {
                return [
                    'id'      => $item->id,
                    'title'   => $item->title,
                    'content' => $item->content,
                    'date'    => $item->created_at->diffForHumans(),
                    'type'    => 'internal'
                ];
            });

        return response()->json([
            'count' => $announcements->count(),
            'data'  => $announcements
        ]);
    })->name('api.announcements');

    // Client Details (Helper untuk form input manual)
    Route::get('/api/clients/{client}/details', function (\App\Models\Client $client) {
        return response()->json([
            'client_id' => $client->client_id,
            'balance' => $client->balance,
        ]);
    })->name('api.clients.details');

    // Invoice Items
    Route::get('/api/invoices/{invoice}/items', function (Illuminate\Http\Request $request, \App\Models\Invoice $invoice) {
        if ($request->user()->cannot('view', $invoice)) { return response()->json(['message' => 'Unauthorized'], 403); }
        $invoice->load('items.product');
        return response()->json(['invoice' => $invoice, 'items' => $invoice->items]);
    })->name('api.invoices.items');

    // Supplier Details
    Route::get('/api/suppliers/{supplier}/details', function (\App\Models\Supplier $supplier) {
        return response()->json([
            'supplier_id' => $supplier->supplier_id,
            'balance' => $supplier->balance,
        ]);
    })->name('api.suppliers.details');

    // PO Items
    Route::get('/api/purchase-orders/{purchaseOrder}/items', function (Illuminate\Http\Request $request, \App\Models\PurchaseOrder $purchaseOrder) {
        if ($request->user()->cannot('view', $purchaseOrder)) { return response()->json(['message' => 'Unauthorized'], 403); }
        
        $purchaseOrder->load(['items.product.unit', 'items.discounts', 'tax']);
        return response()->json([
            'items' => $purchaseOrder->items,
            'po' => [
                'tax_rate' => $purchaseOrder->tax->rate ?? 0,
                'disc_fee_percent' => $purchaseOrder->disc_fee_percent ?? 0,
                'use_custom_dpp' => $purchaseOrder->use_custom_dpp_factor,
                'custom_dpp_factor' => $purchaseOrder->custom_dpp_factor ?? 1,
            ]
        ]);
    })->name('api.purchase-orders.items');

    // ==========================================
    // CRM / LEAD MANAGEMENT
    // ==========================================
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/kanban', [\App\Http\Controllers\Admin\CRM\LeadController::class, 'index'])->name('leads.index');
        Route::post('/leads', [\App\Http\Controllers\Admin\CRM\LeadController::class, 'store'])->name('leads.store');
        Route::get('/leads/{id}', [\App\Http\Controllers\Admin\CRM\LeadController::class, 'show'])->name('leads.show');
        Route::patch('/leads/{id}/stage', [\App\Http\Controllers\Admin\CRM\LeadController::class, 'updateStage'])->name('leads.update-stage');
        Route::post('/leads/{id}/convert', [\App\Http\Controllers\Admin\CRM\LeadController::class, 'convertToClient'])->name('leads.convert');
        Route::post('/leads/{id}/activities', [\App\Http\Controllers\Admin\CRM\LeadActivityController::class, 'store'])->name('lead-activities.store');
    });

    // ==========================================
    // HR & PAYROLL
    // ==========================================
    Route::prefix('hr')->name('hr.')->group(function () {
        // Attendance & Shift
        Route::resource('presence-schedules', \App\Http\Controllers\Admin\PresenceScheduleController::class);
        Route::resource('presence-sessions', \App\Http\Controllers\Admin\PresenceSessionController::class);
        Route::resource('presence-logs', \App\Http\Controllers\Admin\PresenceLogController::class);
        Route::resource('shifts', \App\Http\Controllers\Admin\HR\ShiftController::class);
        
        // Overtime
        Route::patch('overtime-requests/{id}/status', [\App\Http\Controllers\Admin\HR\OvertimeRequestController::class, 'updateStatus'])->name('overtime-requests.status');
        Route::resource('overtime-requests', \App\Http\Controllers\Admin\HR\OvertimeRequestController::class);
    });

    // ==========================================
    // HUMAN RESOURCES (HR) & PAYROLL
    // ==========================================
    Route::prefix('reimbursements')->name('reimbursements.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'store'])->name('store');
        Route::get('/{reimbursement}', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'show'])->name('show');
        Route::get('/{reimbursement}/edit', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], '/{reimbursement}', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'update'])->name('update');
        Route::delete('/{reimbursement}', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'destroy'])->name('destroy');
        Route::post('/{reimbursement}/submit', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'submit'])->name('submit');
        Route::post('/{reimbursement}/revert-to-draft', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'revertToDraft'])->name('revert-to-draft');
        Route::post('/{reimbursement}/approve', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'approve'])->name('approve');
        Route::post('/{reimbursement}/reject', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'reject'])->name('reject');
        Route::post('/{reimbursement}/pay', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'pay'])->name('pay');
        Route::post('/{reimbursement}/void', [\App\Http\Controllers\Admin\HR\ReimbursementController::class, 'void'])->name('void');
    });

    Route::prefix('leaves')->name('leaves.')->group(function () {
        // Master Leave Types
        Route::patch('/types/{id}/toggle-status', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'toggleStatus'])->name('types.toggle-status');
        Route::patch('/types/{id}/restore', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'restore'])->name('types.restore')->withTrashed();
        Route::delete('/types/{id}/force-delete', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'forceDelete'])->name('types.force-delete')->withTrashed();
        Route::get('/types', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'index'])->name('types.index');
        Route::post('/types', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'store'])->name('types.store');
        Route::put('/types/{id}', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'update'])->name('types.update');
        Route::delete('/types/{id}', [\App\Http\Controllers\Admin\HR\LeaveTypeController::class, 'destroy'])->name('types.destroy');

        // Leave Requests
        Route::get('/requests', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/create', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{id}', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'show'])->name('requests.show');
        Route::get('/requests/{id}/edit', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'edit'])->name('requests.edit');
        Route::put('/requests/{id}', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'update'])->name('requests.update');
        Route::delete('/requests/{id}', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'destroy'])->name('requests.destroy');
        Route::post('/requests/{id}/submit', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'submit'])->name('requests.submit');
        Route::post('/requests/{id}/approve', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{id}/reject', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{id}/cancel', [\App\Http\Controllers\Admin\HR\LeaveRequestController::class, 'cancel'])->name('requests.cancel');
    });
    Route::prefix('payroll')->name('payroll.')->group(function () {
        // Payroll Components
        Route::patch('/components/{id}/toggle-status', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'toggleStatus'])->name('components.toggle-status');
        Route::patch('/components/{id}/restore', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'restore'])->name('components.restore')->withTrashed();
        Route::delete('/components/{id}/force-delete', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'forceDelete'])->name('components.force-delete')->withTrashed();
        Route::get('/components', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'index'])->name('components.index');
        Route::post('/components', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'store'])->name('components.store');
        Route::put('/components/{id}', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'update'])->name('components.update');
        Route::delete('/components/{id}', [\App\Http\Controllers\Admin\PayrollComponentController::class, 'destroy'])->name('components.destroy');
        
        // Payroll Data
        Route::get('/', [\App\Http\Controllers\Admin\PayrollController::class, 'index'])->name('index');
        Route::post('/generate', [\App\Http\Controllers\Admin\PayrollController::class, 'generate'])->name('generate');
        Route::post('/batch-approve', [\App\Http\Controllers\Admin\PayrollController::class, 'batchApprove'])->name('batch-approve');
        Route::post('/batch-pay', [\App\Http\Controllers\Admin\PayrollController::class, 'batchPay'])->name('batch-pay');
        Route::get('/{payroll}', [\App\Http\Controllers\Admin\PayrollController::class, 'show'])->name('show');
        Route::get('/{payroll}/pdf', [\App\Http\Controllers\Admin\PayrollController::class, 'exportPdf'])->name('pdf');
        Route::post('/{payroll}/recalculate', [\App\Http\Controllers\Admin\PayrollController::class, 'recalculate'])->name('recalculate');
        Route::post('/{payroll}/approve', [\App\Http\Controllers\Admin\PayrollController::class, 'approve'])->name('approve');
        Route::post('/{payroll}/pay', [\App\Http\Controllers\Admin\PayrollController::class, 'pay'])->name('pay');
        Route::post('/{payroll}/void', [\App\Http\Controllers\Admin\PayrollController::class, 'void'])->name('void');
        Route::delete('/{payroll}', [\App\Http\Controllers\Admin\PayrollController::class, 'destroy'])->name('destroy');
    });

    // ==========================================
    // PROJECTS & JOB COSTING
    // ==========================================
    // Projects
    Route::patch('projects/{id}/cancel', [\App\Http\Controllers\Admin\ProjectController::class, 'cancel'])->name('projects.cancel');
    Route::resource('projects', \App\Http\Controllers\Admin\ProjectController::class);
    Route::patch('project-material-usages/{id}/post', [\App\Http\Controllers\Admin\ProjectMaterialUsageController::class, 'post'])->name('project-material-usages.post');
    Route::patch('project-material-usages/{id}/cancel', [\App\Http\Controllers\Admin\ProjectMaterialUsageController::class, 'cancel'])->name('project-material-usages.cancel');
    Route::resource('project-material-usages', \App\Http\Controllers\Admin\ProjectMaterialUsageController::class);

    // --- MANUFAKTUR (BOM & PRODUKSI) ---
    Route::patch('bill-of-materials/{id}/status', [\App\Http\Controllers\Admin\BillOfMaterialController::class, 'updateStatus'])->name('bill-of-materials.status');
    Route::resource('bill-of-materials', \App\Http\Controllers\Admin\BillOfMaterialController::class);
    Route::patch('production-orders/{id}/status', [\App\Http\Controllers\Admin\ProductionOrderController::class, 'updateStatus'])->name('production-orders.status');
    Route::resource('production-orders', \App\Http\Controllers\Admin\ProductionOrderController::class);

    // Sales Commissions (Phase 2)
    Route::patch('sales-commissions/{id}/mark-paid', [\App\Http\Controllers\Admin\SalesCommissionController::class, 'markAsPaid'])->name('sales-commissions.mark-paid');
    Route::get('sales-commissions', [\App\Http\Controllers\Admin\SalesCommissionController::class, 'index'])->name('sales-commissions.index');

    // Fallback: URL tidak dikenal dalam area Admin → tampil halaman 404 Inertia (Vue)
    Route::fallback(function () {
        return \Inertia\Inertia::render('Error/Index', ['status' => 404]);
    });

});
