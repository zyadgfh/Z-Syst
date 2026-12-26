<?php

use App\Http\Controllers\Admin as ADMIN;
use Illuminate\Support\Facades\Route;

Route::group(['as' => 'admin.', 'prefix' => 'admin', 'middleware' => ['auth', 'admin', 'tenant.check']], function () {
    Route::get('/', [ADMIN\DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/get-dashboard', [ADMIN\DashboardController::class, 'getDashboardData'])->name('dashboard.data');
    Route::get('/yearly-subscriptions', [ADMIN\DashboardController::class, 'yearlySubscriptions'])->name('dashboard.subscriptions');
    Route::get('/plans-overview', [ADMIN\DashboardController::class, 'subscriptionPlan'])->name('dashboard.plans-overview');

    Route::resource('users', ADMIN\UserController::class)->except('show');
    Route::post('users/filter', [ADMIN\UserController::class, 'zsystFilter'])->name('users.filter');
    Route::post('users/status/{id}', [ADMIN\UserController::class, 'status'])->name('users.status');
    Route::post('users/delete-all', [ADMIN\UserController::class, 'deleteAll'])->name('users.delete-all');
    Route::post('users/bulk-change-status', [ADMIN\UserController::class, 'bulkChangeStatus'])->name('users.bulk-change-status');
    Route::get('users/statistics', [ADMIN\UserController::class, 'statistics'])->name('users.statistics');
    Route::get('users/role-statistics', [ADMIN\UserController::class, 'roleStatistics'])->name('users.role-statistics');
    Route::get('users/permissions-grouped', [ADMIN\UserController::class, 'permissionsGrouped'])->name('users.permissions-grouped');
    Route::get('users/{user}/permissions', [ADMIN\UserController::class, 'userPermissions'])->name('users.permissions');
    Route::post('users/clone-permissions', [ADMIN\UserController::class, 'clonePermissions'])->name('users.clone-permissions');
    Route::get('users-excel', [ADMIN\UserController::class, 'exportExcel'])->name('users.excel');
    Route::get('users-csv', [ADMIN\UserController::class, 'exportCsv'])->name('users.csv');

    // Website Languages (platform-level, superadmin only)
    Route::prefix('website-setting/languages')->name('website-setting.languages.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [ADMIN\ZSystLanguageController::class, 'index'])->name('index');
        Route::get('create', [ADMIN\ZSystLanguageController::class, 'create'])->name('create');
        Route::post('/', [ADMIN\ZSystLanguageController::class, 'store'])->name('store');
        Route::get('{language}/edit', [ADMIN\ZSystLanguageController::class, 'edit'])->name('edit');
        Route::put('{language}', [ADMIN\ZSystLanguageController::class, 'update'])->name('update');
        Route::delete('{language}', [ADMIN\ZSystLanguageController::class, 'destroy'])->name('destroy');
        Route::post('status/{id}', [ADMIN\ZSystLanguageController::class, 'status'])->name('status');
        Route::post('delete-all', [ADMIN\ZSystLanguageController::class, 'deleteAll'])->name('delete-all');
    });

    Route::resource('banners', ADMIN\ZSystBannerController::class)->except('show', 'edit', 'create');
    Route::post('banners/filter', [ADMIN\ZSystBannerController::class, 'zsystFilter'])->name('banners.filter');
    Route::post('banners/status/{id}', [ADMIN\ZSystBannerController::class, 'status'])->name('banners.status');
    Route::post('banners/delete-all', [ADMIN\ZSystBannerController::class, 'deleteAll'])->name('banners.delete-all');
    Route::get('banner/excel', [ADMIN\ZSystBannerController::class, 'exportExcel'])->name('banners.excel');
    Route::get('banner/csv', [ADMIN\ZSystBannerController::class, 'exportCsv'])->name('banners.csv');

    // Subscription Plans
    Route::resource('plans', ADMIN\ZSystPlanController::class)->except('show');
    Route::post('plans/filter', [ADMIN\ZSystPlanController::class, 'zsystFilter'])->name('plans.filter');
    Route::post('plans/status/{id}', [ADMIN\ZSystPlanController::class, 'status'])->name('plans.status');
    Route::post('plans/delete-all', [ADMIN\ZSystPlanController::class, 'deleteAll'])->name('plans.delete-all');
    Route::get('plans-excel', [ADMIN\ZSystPlanController::class, 'exportExcel'])->name('plans.excel');
    Route::get('plans-csv', [ADMIN\ZSystPlanController::class, 'exportCsv'])->name('plans.csv');
    Route::get('plans/statistics', [ADMIN\ZSystPlanController::class, 'statistics'])->name('plans.statistics');
    Route::get('plans/popular', [ADMIN\ZSystPlanController::class, 'popularPlans'])->name('plans.popular');
    Route::get('plans/{plan}/usage', [ADMIN\ZSystPlanController::class, 'planUsage'])->name('plans.usage');
    Route::post('plans/calculate-proration', [ADMIN\ZSystPlanController::class, 'calculateProration'])->name('plans.calculate-proration');

    // Business (no `show` action exists on the controller — a registered
    // show route only produced a 500; F-05)
    Route::resource('business', ADMIN\ZSystBusinessController::class)->except('show');
    // business.* is platform-level (superadmin-only in config/supabase.php):
    // upgradePlan writes a payment_status=paid subscription (self-approval
    // otherwise), and filter/exports dump the unscoped businesses table.
    Route::put('business/upgrade-plan/{id}', [ADMIN\ZSystBusinessController::class, 'upgradePlan'])->name('business.upgrade.plan')->middleware('permission:business-update');
    Route::post('business/filter', [ADMIN\ZSystBusinessController::class, 'zsystFilter'])->name('business.filter')->middleware('permission:business-read');
    Route::post('business/status/{id}', [ADMIN\ZSystBusinessController::class, 'status'])->name('business.status');
    Route::post('business/delete-all', [ADMIN\ZSystBusinessController::class, 'deleteAll'])->name('business.delete-all');
    Route::get('business-excel', [ADMIN\ZSystBusinessController::class, 'exportExcel'])->name('business.excel')->middleware('permission:business-read');
    Route::get('business-csv', [ADMIN\ZSystBusinessController::class, 'exportCsv'])->name('business.csv')->middleware('permission:business-read');

    // Business Categories
    Route::resource('business-categories', ADMIN\ZSystBusinessCategoryController::class)->except('show');
    Route::post('business-category/filter', [ADMIN\ZSystBusinessCategoryController::class, 'zsystFilter'])->name('business-categories.filter');
    Route::post('business-categories/status/{id}', [ADMIN\ZSystBusinessCategoryController::class, 'status'])->name('business-categories.status');
    Route::post('business-categories/delete-all', [ADMIN\ZSystBusinessCategoryController::class, 'deleteAll'])->name('business-categories.delete-all');
    Route::get('business-categories-excel', [ADMIN\ZSystBusinessCategoryController::class, 'exportExcel'])->name('business-categories.excel');
    Route::get('business-categories-csv', [ADMIN\ZSystBusinessCategoryController::class, 'exportCsv'])->name('business-categories.csv');

    Route::resource('profiles', ADMIN\ProfileController::class)->only('index', 'update');

    Route::resource('subscription-reports', ADMIN\SubscriptionReport::class)->only('index');
    Route::post('subscription-reports/filter', [ADMIN\SubscriptionReport::class, 'zsystFilter'])->name('subscription-reports.filter');
    // Approving or rejecting a manual payment request is a platform action, so
    // it is gated on the role rather than left to the panel-wide allowance that
    // owner roles get. The money for a subscription goes to the platform, not to
    // the tenant — and PlanSubscribe is TenantScoped, which restricts a
    // shop-owner to their own business's rows. That is exactly the wrong scope
    // here: it means a shop-owner reaching these routes finds precisely the
    // request they submitted themselves, and `paid()` marks it paid and extends
    // business.will_expire. Self-approval of a subscription that was never paid
    // for. superadmin is the only role that is unscoped by TenantScoped and the
    // only one with a claim to know the money arrived.
    //
    // This matters more now that automatic gateway payments are switched off
    // (config/payments.php) and this is the path that grants a subscription.
    Route::post('subscription-reports/reject/{id}', [ADMIN\SubscriptionReport::class, 'reject'])->name('subscription-reports.reject')->middleware('role:superadmin');
    Route::post('subscription-reports/paid/{id}', [ADMIN\SubscriptionReport::class, 'paid'])->name('subscription-reports.paid')->middleware('role:superadmin');
    Route::get('subscription-report/get-invoice/{id}', [ADMIN\SubscriptionReport::class, 'getInvoice'])->name('subscription-reports.invoice');
    Route::get('subscription-reports-excel', [ADMIN\SubscriptionReport::class, 'exportExcel'])->name('subscription-reports.excel');
    Route::get('subscription-reports-csv', [ADMIN\SubscriptionReport::class, 'exportCsv'])->name('subscription-reports.csv');

    Route::resource('manual-payments', ADMIN\ZSystManualPaymentReportController::class)->only('index');
    Route::post('manual-payments/filter', [ADMIN\ZSystManualPaymentReportController::class, 'zsystFilter'])->name('manual-payments.filter');
    // Same gate, same reason — these two review the identical PlanSubscribe rows
    // as subscription-reports above, through a different screen.
    Route::post('manual-payments/reject/{id}', [ADMIN\ZSystManualPaymentReportController::class, 'reject'])->name('manual-payments.reject')->middleware('role:superadmin');
    Route::post('manual-payments/paid/{id}', [ADMIN\ZSystManualPaymentReportController::class, 'paid'])->name('manual-payments.paid')->middleware('role:superadmin');
    Route::get('manual-payments/get-invoice/{id}', [ADMIN\ZSystManualPaymentReportController::class, 'getInvoice'])->name('manual-payments.invoice');
    Route::get('manual-payments-excel', [ADMIN\ZSystManualPaymentReportController::class, 'exportExcel'])->name('manual-payments.excel');
    Route::get('manual-payments-csv', [ADMIN\ZSystManualPaymentReportController::class, 'exportCsv'])->name('manual-payments.csv');

    // Paid signups waiting for their transfer to be confirmed. Approving one
    // creates the business and the app_users row — the only path that does.
    Route::get('subscription-requests', [ADMIN\SubscriptionRequestController::class, 'index'])->name('subscription-requests.index');
    Route::post('subscription-requests/approve/{id}', [ADMIN\SubscriptionRequestController::class, 'approve'])->name('subscription-requests.approve');
    Route::post('subscription-requests/reject/{id}', [ADMIN\SubscriptionRequestController::class, 'reject'])->name('subscription-requests.reject');

    // Expired Business
    Route::resource('expired-business', ADMIN\ZSystExpireBusinessReportController::class)->only('index');
    Route::post('expired-business/filter', [ADMIN\ZSystExpireBusinessReportController::class, 'zsystFilter'])->name('expired-business.filter');
    Route::get('expired-business-excel', [ADMIN\ZSystExpireBusinessReportController::class, 'exportExcel'])->name('expired-business.excel');
    Route::get('expired-business-csv', [ADMIN\ZSystExpireBusinessReportController::class, 'exportCsv'])->name('expired-business.csv');

    // Active Business
    Route::resource('active-stores', ADMIN\ZSystActiveBusinessReportController::class)->only('index');
    Route::post('active-stores/filter', [ADMIN\ZSystActiveBusinessReportController::class, 'zsystFilter'])->name('active-stores.filter');
    Route::get('active-stores-excel', [ADMIN\ZSystActiveBusinessReportController::class, 'exportExcel'])->name('active-stores.excel');
    Route::get('active-stores-csv', [ADMIN\ZSystActiveBusinessReportController::class, 'exportCsv'])->name('active-stores.csv');

    // Roles & Permissions
    Route::resource('roles', ADMIN\RoleController::class)->except('show');
    Route::resource('permissions', ADMIN\PermissionController::class)->only('index', 'store');

    // Settings
    Route::resource('settings', ADMIN\SettingController::class)->only('index', 'update');

    // Per-user admin theme (config/themes.php). No permission gate on purpose:
    // it changes how this one user sees the panel, never what they can reach.
    Route::post('theme', [ADMIN\ThemeController::class, 'update'])->name('theme.update');

    // Per-user display preferences (config/display.php): month-name language
    // and currency. Same reasoning as the theme: presentation, no permission.
    Route::post('display', [ADMIN\DisplayPreferenceController::class, 'update'])->name('display.update');
    Route::resource('system-settings', ADMIN\SystemSettingController::class)->only('index', 'store');

    // Gateway
    Route::resource('gateways', ADMIN\GatewayController::class)->only('index', 'update');
    
    // Tenant Payment Settings
    Route::resource('tenant-payment-settings', ADMIN\TenantPaymentSettingController::class);
    Route::post('tenant-payment-settings/{id}/toggle', [ADMIN\TenantPaymentSettingController::class, 'toggleStatus'])->name('tenant-payment-settings.toggle');
    Route::get('tenant-payment-settings/tenant/{tenantId}', [ADMIN\TenantPaymentSettingController::class, 'getTenantSettings'])->name('tenant-payment-settings.tenant');

    Route::resource('currencies', ADMIN\ZSystCurrencyController::class)->except('show');
    Route::post('currencies/filter', [ADMIN\ZSystCurrencyController::class, 'zsystFilter'])->name('currencies.filter');
    Route::match(['get', 'post'], 'currencies/default/{id}', [ADMIN\ZSystCurrencyController::class, 'default'])->name('currencies.default');
    Route::post('currencies/delete-all', [ADMIN\ZSystCurrencyController::class, 'deleteAll'])->name('currencies.delete-all');
    Route::get('currencies-excel', [ADMIN\ZSystCurrencyController::class, 'exportExcel'])->name('currencies.excel');
    Route::get('currencies-csv', [ADMIN\ZSystCurrencyController::class, 'exportCsv'])->name('currencies.csv');

    // Languages
    Route::resource('website-setting/languages', ADMIN\ZSystLanguageController::class)->except('show');
    Route::post('website-setting/languages/status/{id}', [ADMIN\ZSystLanguageController::class, 'status'])->name('website-setting.languages.status');
    Route::post('website-setting/languages/delete-all', [ADMIN\ZSystLanguageController::class, 'deleteAll'])->name('website-setting.languages.delete-all');

    // Prescriptions
    Route::resource('prescriptions', ADMIN\ZSystPrescriptionController::class)->except('show', 'edit', 'create');
    Route::post('prescriptions/filter', [ADMIN\ZSystPrescriptionController::class, 'zsystFilter'])->name('prescriptions.filter');
    Route::post('prescriptions/status/{id}', [ADMIN\ZSystPrescriptionController::class, 'status'])->name('prescriptions.status');
    Route::post('prescriptions/delete-all', [ADMIN\ZSystPrescriptionController::class, 'deleteAll'])->name('prescriptions.delete-all');
    Route::post('prescriptions/link-to-sale/{id}', [ADMIN\ZSystPrescriptionController::class, 'linkToSale'])->name('prescriptions.link-to-sale');

    // Notifications manager
    Route::prefix('notifications')->controller(ADMIN\NotificationController::class)->name('notifications.')->group(function () {
        Route::get('/', 'mtIndex')->name('index');
        Route::get('/{id}', 'mtView')->name('mtView');
        Route::get('view/all/', 'mtReadAll')->name('mtReadAll');
    });

    // Warehouses
    Route::resource('warehouses', ADMIN\WarehouseController::class)->except('show');
    Route::get('warehouses/statistics', [ADMIN\WarehouseController::class, 'statistics'])->name('warehouses.statistics');
    Route::get('warehouses/{warehouse}', [ADMIN\WarehouseController::class, 'show'])->name('warehouses.show');
    Route::post('warehouses/{warehouse}/set-default', [ADMIN\WarehouseController::class, 'setDefault'])->name('warehouses.set-default');
    Route::post('warehouses/{warehouse}/add-stock', [ADMIN\WarehouseController::class, 'addStock'])->name('warehouses.add-stock');
    Route::post('warehouses/{warehouse}/remove-stock', [ADMIN\WarehouseController::class, 'removeStock'])->name('warehouses.remove-stock');

    // Stock Transfers
    Route::resource('stock-transfers', ADMIN\StockTransferController::class)->except('show');
    Route::get('stock-transfers/statistics', [ADMIN\StockTransferController::class, 'statistics'])->name('stock-transfers.statistics');
    Route::get('stock-transfers/stock-distribution', [ADMIN\StockTransferController::class, 'stockDistribution'])->name('stock-transfers.stock-distribution');
    Route::get('stock-transfers/{transfer}', [ADMIN\StockTransferController::class, 'show'])->name('stock-transfers.show');
    Route::post('stock-transfers/{transfer}/complete', [ADMIN\StockTransferController::class, 'complete'])->name('stock-transfers.complete');
    Route::post('stock-transfers/{transfer}/cancel', [ADMIN\StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');


    // Traceability & Recall
    Route::get('traceability', [ADMIN\TraceabilityController::class, 'index'])->name('traceability.index');
    Route::get('traceability/batch-lots', [ADMIN\TraceabilityController::class, 'batchLots'])->name('traceability.batch-lots');
    Route::post('traceability/batch-lots', [ADMIN\TraceabilityController::class, 'createBatchLot'])->name('traceability.create-batch-lot');
    Route::put('traceability/batch-lots/{batchLot}', [ADMIN\TraceabilityController::class, 'updateBatchLot'])->name('traceability.update-batch-lot');
    Route::delete('traceability/batch-lots/{batchLot}', [ADMIN\TraceabilityController::class, 'destroyBatchLot'])->name('traceability.destroy-batch-lot');
    Route::get('traceability/recalls', [ADMIN\TraceabilityController::class, 'recalls'])->name('traceability.recalls');
    Route::post('traceability/recalls', [ADMIN\TraceabilityController::class, 'initiateRecall'])->name('traceability.initiate-recall');
    Route::post('traceability/recalls/{recall}/resolve', [ADMIN\TraceabilityController::class, 'resolveRecall'])->name('traceability.resolve-recall');
    Route::delete('traceability/recalls/{recall}', [ADMIN\TraceabilityController::class, 'destroyRecall'])->name('traceability.destroy-recall');
    Route::get('traceability/product-traceability', [ADMIN\TraceabilityController::class, 'getProductTraceability'])->name('traceability.product-traceability');
    Route::get('traceability/statistics', [ADMIN\TraceabilityController::class, 'statistics'])->name('traceability.statistics');
    Route::get('traceability/recall-statistics', [ADMIN\TraceabilityController::class, 'recallStatistics'])->name('traceability.recall-statistics');
    Route::get('traceability/expiring-batches', [ADMIN\TraceabilityController::class, 'expiringBatches'])->name('traceability.expiring-batches');
    Route::get('traceability/expired-batches', [ADMIN\TraceabilityController::class, 'expiredBatches'])->name('traceability.expired-batches');

    // Loyalty & CRM
    Route::get('loyalty', [ADMIN\LoyaltyController::class, 'index'])->name('loyalty.index');
    Route::get('loyalty/programs', [ADMIN\LoyaltyController::class, 'programs'])->name('loyalty.programs');
    Route::post('loyalty/programs', [ADMIN\LoyaltyController::class, 'store'])->name('loyalty.store');
    Route::get('loyalty/create', [ADMIN\LoyaltyController::class, 'create'])->name('loyalty.create');
    Route::get('loyalty/{program}/edit', [ADMIN\LoyaltyController::class, 'edit'])->name('loyalty.edit');
    Route::put('loyalty/{program}', [ADMIN\LoyaltyController::class, 'update'])->name('loyalty.update');
    Route::delete('loyalty/{program}', [ADMIN\LoyaltyController::class, 'destroy'])->name('loyalty.destroy');
    Route::get('loyalty/transactions', [ADMIN\LoyaltyController::class, 'transactions'])->name('loyalty.transactions');
    Route::get('loyalty/interactions', [ADMIN\LoyaltyController::class, 'interactions'])->name('loyalty.interactions');
    Route::post('loyalty/interactions', [ADMIN\LoyaltyController::class, 'createInteraction'])->name('loyalty.create-interaction');
    Route::get('loyalty/statistics', [ADMIN\LoyaltyController::class, 'statistics'])->name('loyalty.statistics');
    Route::get('loyalty/crm-statistics', [ADMIN\LoyaltyController::class, 'crmStatistics'])->name('loyalty.crm-statistics');
    Route::get('loyalty/customer-loyalty', [ADMIN\LoyaltyController::class, 'customerLoyalty'])->name('loyalty.customer-loyalty');
    Route::get('loyalty/customer-interactions', [ADMIN\LoyaltyController::class, 'customerInteractions'])->name('loyalty.customer-interactions');
    Route::get('loyalty/top-loyal-customers', [ADMIN\LoyaltyController::class, 'topLoyalCustomers'])->name('loyalty.top-loyal-customers');

    // Receipts
    Route::get('receipts', [ADMIN\ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('receipts/settings', [ADMIN\ReceiptController::class, 'settings'])->name('receipts.settings');
    Route::put('receipts/settings', [ADMIN\ReceiptController::class, 'updateSettings'])->name('receipts.update-settings');
    Route::get('receipts/{receipt}', [ADMIN\ReceiptController::class, 'show'])->name('receipts.show');
    Route::post('receipts/generate-sale', [ADMIN\ReceiptController::class, 'generateSale'])->name('receipts.generate-sale');
    Route::post('receipts/generate-purchase', [ADMIN\ReceiptController::class, 'generatePurchase'])->name('receipts.generate-purchase');
    Route::get('receipts/{receipt}/download-pdf', [ADMIN\ReceiptController::class, 'downloadPdf'])->name('receipts.download-pdf');
    Route::get('receipts/{receipt}/view-html', [ADMIN\ReceiptController::class, 'viewHtml'])->name('receipts.view-html');
    Route::post('receipts/{receipt}/mark-printed', [ADMIN\ReceiptController::class, 'markPrinted'])->name('receipts.mark-printed');
    Route::post('receipts/{receipt}/regenerate', [ADMIN\ReceiptController::class, 'regenerate'])->name('receipts.regenerate');
    Route::delete('receipts/{receipt}', [ADMIN\ReceiptController::class, 'destroy'])->name('receipts.destroy');
    Route::get('receipts/statistics', [ADMIN\ReceiptController::class, 'statistics'])->name('receipts.statistics');

    // Supplier Invoices
    Route::resource('supplier-invoices', ADMIN\SupplierInvoiceController::class)->except('show');
    Route::get('supplier-invoices/{supplierInvoice}', [ADMIN\SupplierInvoiceController::class, 'show'])->name('supplier-invoices.show');
    Route::post('supplier-invoices/{supplierInvoice}/approve', [ADMIN\SupplierInvoiceController::class, 'approve'])->name('supplier-invoices.approve');
    Route::post('supplier-invoices/{supplierInvoice}/reject', [ADMIN\SupplierInvoiceController::class, 'reject'])->name('supplier-invoices.reject');
    Route::post('supplier-invoices/{supplierInvoice}/cancel', [ADMIN\SupplierInvoiceController::class, 'cancel'])->name('supplier-invoices.cancel');
    Route::post('supplier-invoices/{supplierInvoice}/add-payment', [ADMIN\SupplierInvoiceController::class, 'addPayment'])->name('supplier-invoices.add-payment');
    Route::post('supplier-invoices/payments/{paymentId}/approve', [ADMIN\SupplierInvoiceController::class, 'approvePayment'])->name('supplier-invoices.approve-payment');
    Route::get('supplier-invoices/pending', [ADMIN\SupplierInvoiceController::class, 'pending'])->name('supplier-invoices.pending');
    Route::get('supplier-invoices/overdue', [ADMIN\SupplierInvoiceController::class, 'overdue'])->name('supplier-invoices.overdue');
    Route::get('supplier-invoices/unpaid', [ADMIN\SupplierInvoiceController::class, 'unpaid'])->name('supplier-invoices.unpaid');
    Route::get('supplier-invoices/statistics', [ADMIN\SupplierInvoiceController::class, 'statistics'])->name('supplier-invoices.statistics');
    Route::get('supplier-invoices/aging-report', [ADMIN\SupplierInvoiceController::class, 'agingReport'])->name('supplier-invoices.aging-report');
    Route::post('supplier-invoices/create-from-purchase', [ADMIN\SupplierInvoiceController::class, 'createFromPurchase'])->name('supplier-invoices.create-from-purchase');

    // Doctor Attention Alerts
    Route::get('doctor-attention/dashboard', [ADMIN\DoctorAttentionController::class, 'dashboard'])->name('doctor-attention.dashboard');
    Route::get('doctor-attention/needing-attention', [ADMIN\DoctorAttentionController::class, 'needingAttention'])->name('doctor-attention.needing-attention');
    Route::get('doctor-attention/critical', [ADMIN\DoctorAttentionController::class, 'critical'])->name('doctor-attention.critical');
    Route::get('doctor-attention/alerts', [ADMIN\DoctorAttentionController::class, 'alerts'])->name('doctor-attention.alerts');
    Route::post('doctor-attention/alerts/{alertId}/read', [ADMIN\DoctorAttentionController::class, 'markAsRead'])->name('doctor-attention.mark-read');
    Route::post('doctor-attention/alerts/{alertId}/action', [ADMIN\DoctorAttentionController::class, 'markAsActionTaken'])->name('doctor-attention.mark-action');
    Route::get('doctor-attention/statistics', [ADMIN\DoctorAttentionController::class, 'statistics'])->name('doctor-attention.statistics');
    Route::put('doctor-attention/settings', [ADMIN\DoctorAttentionController::class, 'updateSettings'])->name('doctor-attention.update-settings');
    Route::get('doctor-attention/settings', [ADMIN\DoctorAttentionController::class, 'getSettings'])->name('doctor-attention.get-settings');
    Route::post('doctor-attention/calculate-scores', [ADMIN\DoctorAttentionController::class, 'calculateScores'])->name('doctor-attention.calculate-scores');
    Route::post('doctor-attention/record-activity', [ADMIN\DoctorAttentionController::class, 'recordActivity'])->name('doctor-attention.record-activity');

    // Purchase Orders
    Route::resource('purchase-orders', ADMIN\PurchaseOrderController::class)->except('show');
    Route::get('purchase-orders/{purchaseOrder}', [ADMIN\PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::post('purchase-orders/{purchaseOrder}/send', [ADMIN\PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
    Route::post('purchase-orders/{purchaseOrder}/approve', [ADMIN\PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
    Route::post('purchase-orders/{purchaseOrder}/reject', [ADMIN\PurchaseOrderController::class, 'reject'])->name('purchase-orders.reject');
    Route::post('purchase-orders/{purchaseOrder}/cancel', [ADMIN\PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    Route::post('purchase-orders/{purchaseOrder}/restore', [ADMIN\PurchaseOrderController::class, 'restore'])->name('purchase-orders.restore');
    Route::post('purchase-orders/{purchaseOrder}/convert', [ADMIN\PurchaseOrderController::class, 'convertToPurchase'])->name('purchase-orders.convert');
    Route::get('purchase-orders/{purchaseOrder}/pdf', [ADMIN\PurchaseOrderController::class, 'pdf'])->name('purchase-orders.pdf');
    Route::get('purchase-orders/pending', [ADMIN\PurchaseOrderController::class, 'pending'])->name('purchase-orders.pending');
    Route::get('purchase-orders/overdue', [ADMIN\PurchaseOrderController::class, 'overdue'])->name('purchase-orders.overdue');
    Route::get('purchase-orders/statistics', [ADMIN\PurchaseOrderController::class, 'statistics'])->name('purchase-orders.statistics');

    // GRN (Goods Received Notes)
    Route::resource('grn', ADMIN\GRNController::class)->except('show');
    Route::get('grn/pending', [ADMIN\GRNController::class, 'pending'])->name('grn.pending');
    Route::get('grn/statistics', [ADMIN\GRNController::class, 'statistics'])->name('grn.statistics');
    Route::get('grn/{grn}', [ADMIN\GRNController::class, 'show'])->name('grn.show');
    Route::post('grn/{grn}/verify', [ADMIN\GRNController::class, 'verify'])->name('grn.verify');
    Route::post('grn/{grn}/accept', [ADMIN\GRNController::class, 'accept'])->name('grn.accept');
    Route::post('grn/{grn}/reject', [ADMIN\GRNController::class, 'reject'])->name('grn.reject');

    // Advanced Supplier Management
    Route::resource('suppliers', ADMIN\SupplierController::class)->except('show');
    Route::get('suppliers/{supplier}', [ADMIN\SupplierController::class, 'show'])->name('suppliers.show');
    Route::post('suppliers/{supplier}/calculate-performance', [ADMIN\SupplierController::class, 'calculatePerformance'])->name('suppliers.calculate-performance');
    Route::get('suppliers/top-performers', [ADMIN\SupplierController::class, 'topPerformers'])->name('suppliers.top-performers');

    // Supplier Payment Tracking
    Route::resource('supplier-payments', ADMIN\SupplierPaymentController::class)->except('show');
    Route::get('supplier-payments/generate-aging-report', [ADMIN\SupplierPaymentController::class, 'generateAgingReport'])->name('supplier-payments.generate-aging-report');
    Route::get('supplier-payments/{supplierPayment}', [ADMIN\SupplierPaymentController::class, 'show'])->name('supplier-payments.show');
    Route::post('supplier-payments/{supplierPayment}/approve', [ADMIN\SupplierPaymentController::class, 'approve'])->name('supplier-payments.approve');

    // Subscription Management — platform-level: createSubscription() writes
    // status=active/trialing directly (no payment), so allowing a tenant
    // admin to reach store/upgrade/… is a self-grant of paid limits. Reads
    // were already superadmin-only via permission:subscriptions-read (only
    // superadmin's '*' satisfies it in config/supabase.php).
    Route::resource('subscriptions', ADMIN\SubscriptionController::class)->except('show')->middleware('role:superadmin');
    Route::get('subscriptions/expiring', [ADMIN\SubscriptionController::class, 'expiring'])->name('subscriptions.expiring');
    Route::get('subscriptions/trial-ending', [ADMIN\SubscriptionController::class, 'trialEnding'])->name('subscriptions.trial-ending');
    Route::get('subscriptions/{subscription}', [ADMIN\SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('subscriptions/{subscription}/upgrade', [ADMIN\SubscriptionController::class, 'upgrade'])->name('subscriptions.upgrade')->middleware('role:superadmin');
    Route::post('subscriptions/{subscription}/downgrade', [ADMIN\SubscriptionController::class, 'downgrade'])->name('subscriptions.downgrade')->middleware('role:superadmin');
    Route::post('subscriptions/{subscription}/cancel', [ADMIN\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel')->middleware('role:superadmin');
    Route::post('subscriptions/{subscription}/renew', [ADMIN\SubscriptionController::class, 'renew'])->name('subscriptions.renew')->middleware('role:superadmin');
    Route::post('subscriptions/{subscription}/generate-invoice', [ADMIN\SubscriptionController::class, 'generateInvoice'])->name('subscriptions.generate-invoice')->middleware('role:superadmin');

    // Dashboard Reports
    Route::get('dashboard-reports', [ADMIN\DashboardReportController::class, 'index'])->name('dashboard-reports.index');
    Route::get('dashboard-reports/overall', [ADMIN\DashboardReportController::class, 'overall'])->name('dashboard-reports.overall');
    Route::get('dashboard-reports/sales-by-date', [ADMIN\DashboardReportController::class, 'salesByDate'])->name('dashboard-reports.sales-by-date');
    Route::get('dashboard-reports/top-products', [ADMIN\DashboardReportController::class, 'topProducts'])->name('dashboard-reports.top-products');
    Route::get('dashboard-reports/top-customers', [ADMIN\DashboardReportController::class, 'topCustomers'])->name('dashboard-reports.top-customers');
    Route::get('dashboard-reports/profit-loss', [ADMIN\DashboardReportController::class, 'profitLoss'])->name('dashboard-reports.profit-loss');
    Route::get('dashboard-reports/warehouse', [ADMIN\DashboardReportController::class, 'warehouse'])->name('dashboard-reports.warehouse');
    Route::get('dashboard-reports/transfers', [ADMIN\DashboardReportController::class, 'transfers'])->name('dashboard-reports.transfers');
    Route::get('dashboard-reports/recalls', [ADMIN\DashboardReportController::class, 'recalls'])->name('dashboard-reports.recalls');
    Route::get('dashboard-reports/loyalty', [ADMIN\DashboardReportController::class, 'loyalty'])->name('dashboard-reports.loyalty');
    Route::get('dashboard-reports/receipts', [ADMIN\DashboardReportController::class, 'receipts'])->name('dashboard-reports.receipts');
    Route::get('dashboard-reports/comprehensive', [ADMIN\DashboardReportController::class, 'comprehensive'])->name('dashboard-reports.comprehensive');
    Route::get('product-analytics', [ADMIN\ProductAnalyticsController::class, 'index'])->name('product-analytics.index');

    // Audit Logs
    Route::get('audit-logs', [ADMIN\AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('audit-logs/statistics', [ADMIN\AuditLogController::class, 'statistics'])->name('audit-logs.statistics');
    Route::get('audit-logs/model-logs', [ADMIN\AuditLogController::class, 'modelLogs'])->name('audit-logs.model-logs');
    Route::get('audit-logs/{auditLog}', [ADMIN\AuditLogController::class, 'show'])->name('audit-logs.show');
    Route::get('audit-logs/user-logs', [ADMIN\AuditLogController::class, 'userLogs'])->name('audit-logs.user-logs');
    Route::delete('audit-logs/{auditLog}', [ADMIN\AuditLogController::class, 'destroy'])->name('audit-logs.destroy');
    Route::post('audit-logs/clean-old', [ADMIN\AuditLogController::class, 'cleanOldLogs'])->name('audit-logs.clean-old');

    // Device & Print Setup (settings hub) + Web POS
    Route::prefix('device-setup')->name('device-setup.')->group(function () {
        Route::get('/', [ADMIN\DeviceSetupController::class, 'index'])->name('index');
        Route::get('current', [ADMIN\DeviceSetupController::class, 'current'])->name('current');
        Route::post('enroll', [ADMIN\DeviceSetupController::class, 'enroll'])->name('enroll');
        Route::post('scan', [ADMIN\DeviceSetupController::class, 'networkScan'])->name('scan');
        Route::put('preferences', [ADMIN\DeviceSetupController::class, 'updatePreferences'])->name('preferences');
        Route::put('devices/{device}', [ADMIN\DeviceSetupController::class, 'updateDevice'])->name('devices.update');
        Route::post('devices/{device}/approve', [ADMIN\DeviceSetupController::class, 'approve'])->name('devices.approve');
        Route::delete('devices/{device}', [ADMIN\DeviceSetupController::class, 'destroyDevice'])->name('devices.destroy');
        Route::post('printers', [ADMIN\DeviceSetupController::class, 'storePrinter'])->name('printers.store');
        Route::put('printers/{printer}', [ADMIN\DeviceSetupController::class, 'updatePrinter'])->name('printers.update');
        Route::get('printers/{printer}/test', [ADMIN\DeviceSetupController::class, 'testPrinter'])->name('printers.test');
        Route::delete('printers/{printer}', [ADMIN\DeviceSetupController::class, 'destroyPrinter'])->name('printers.destroy');
    });

    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [ADMIN\PosController::class, 'page'])->name('index');
        Route::get('lookup', [ADMIN\PosController::class, 'lookup'])->name('lookup');
        Route::post('checkout', [ADMIN\PosController::class, 'checkout'])->name('checkout');
    });

    // Barcode System
    Route::prefix('barcodes')->name('barcodes.')->group(function () {
        Route::get('/', [ADMIN\BarcodeController::class, 'page'])->name('index');
        Route::get('create', [ADMIN\BarcodeController::class, 'pageCreate'])->name('create');
        Route::post('generate', [ADMIN\BarcodeController::class, 'pageStore'])->name('store');
        Route::get('labels', [ADMIN\BarcodeController::class, 'labels'])->name('labels');
        Route::get('download/{filename}', [ADMIN\BarcodeController::class, 'download'])->name('download');
        Route::get('{barcode}/image', [ADMIN\BarcodeController::class, 'image'])->name('image');
        Route::get('{barcode}', [ADMIN\BarcodeController::class, 'pageShow'])->name('show');
    });

    // Insurance Module
    Route::prefix('insurance')->name('insurance.')->group(function () {
        // Insurance Companies
        Route::resource('companies', ADMIN\InsuranceCompanyController::class)->except('show');
        Route::get('companies/{company}', [ADMIN\InsuranceCompanyController::class, 'show'])->name('companies.show');

        // Insurance Policies
        Route::resource('policies', ADMIN\InsurancePolicyController::class)->except('show');
        Route::get('policies/{policy}', [ADMIN\InsurancePolicyController::class, 'show'])->name('policies.show');
        Route::post('policies/{policy}/check-eligibility', [ADMIN\InsurancePolicyController::class, 'checkEligibility'])->name('policies.check-eligibility');

        // Insurance Claims
        Route::resource('claims', ADMIN\InsuranceClaimController::class)->except('show');
        Route::get('claims/statistics', [ADMIN\InsuranceClaimController::class, 'statistics'])->name('claims.statistics');
        Route::get('claims/{claim}', [ADMIN\InsuranceClaimController::class, 'show'])->name('claims.show');
        Route::post('claims/{claim}/submit', [ADMIN\InsuranceClaimController::class, 'submit'])->name('claims.submit');
        Route::post('claims/{claim}/process', [ADMIN\InsuranceClaimController::class, 'process'])->name('claims.process');
        Route::post('claims/{claim}/payment', [ADMIN\InsuranceClaimController::class, 'processPayment'])->name('claims.payment');
    });

    // ═══ Sales Operations Unit (shifts, stock take, promotions, storefront
    // orders, deliveries, ETA, gateways, accounting, analytics, assistant,
    // live board, 2FA) — kept inside the auth/admin/tenant.check admin. group
    Route::prefix('shifts')->name('shifts.')->group(function () {
    Route::get('/', [ADMIN\ShiftController::class, 'index'])->middleware('permission:shifts-read')->name('index');
    Route::post('open', [ADMIN\ShiftController::class, 'open'])->middleware('permission:shifts-create')->name('open');
    Route::post('{shift}/cash', [ADMIN\ShiftController::class, 'cash'])->middleware('permission:shifts-update')->name('cash');
    Route::post('{shift}/close', [ADMIN\ShiftController::class, 'close'])->middleware('permission:shifts-update')->name('close');
    Route::get('{shift}/report', [ADMIN\ShiftController::class, 'report'])->middleware('permission:shifts-read')->name('report');
});

Route::prefix('stock-take')->name('stocktake.')->group(function () {
    Route::get('/', [ADMIN\StockTakeController::class, 'index'])->middleware('permission:stocktake-read')->name('index');
    Route::post('/', [ADMIN\StockTakeController::class, 'store'])->middleware('permission:stocktake-create')->name('store');
    Route::get('{audit}', [ADMIN\StockTakeController::class, 'show'])->middleware('permission:stocktake-read')->name('show');
    Route::post('{audit}/apply', [ADMIN\StockTakeController::class, 'apply'])->middleware('permission:stocktake-update')->name('apply');
    Route::post('scan', [ADMIN\StockTakeController::class, 'webScan'])->middleware('permission:stocktake-read')->name('scan');
});

Route::prefix('promotions')->name('promotions.')->group(function () {
    Route::get('/', [ADMIN\PromotionController::class, 'index'])->middleware('permission:promotions-read')->name('index');
    Route::post('/', [ADMIN\PromotionController::class, 'store'])->middleware('permission:promotions-create')->name('store');
    Route::put('{promotion}', [ADMIN\PromotionController::class, 'update'])->middleware('permission:promotions-update')->name('update');
    Route::post('{promotion}/toggle', [ADMIN\PromotionController::class, 'toggle'])->middleware('permission:promotions-update')->name('toggle');
    Route::delete('{promotion}', [ADMIN\PromotionController::class, 'destroy'])->middleware('permission:promotions-delete')->name('destroy');
});

Route::get('store-orders', [ADMIN\StoreOrderController::class, 'index'])->name('store-orders.index')->middleware('permission:store-orders-read');
Route::post('store-orders/{order}/status', [ADMIN\StoreOrderController::class, 'status'])->name('store-orders.status')->middleware('permission:store-orders-update');
Route::post('store-orders/{order}/sell', [ADMIN\StoreOrderController::class, 'sell'])->name('store-orders.sell')->middleware('permission:store-orders-update');

Route::get('deliveries', [ADMIN\DeliveryController::class, 'index'])->name('deliveries.index')->middleware('permission:deliveries-read');
Route::post('deliveries', [ADMIN\DeliveryController::class, 'store'])->name('deliveries.store')->middleware('permission:deliveries-create');
Route::post('deliveries/{delivery}/assign', [ADMIN\DeliveryController::class, 'assign'])->name('deliveries.assign')->middleware('permission:deliveries-update');
Route::post('deliveries/{delivery}/status', [ADMIN\DeliveryController::class, 'status'])->name('deliveries.status')->middleware('permission:deliveries-update');

Route::prefix('eta')->name('eta.')->group(function () {
    Route::get('/', [ADMIN\EtaInvoiceController::class, 'index'])->middleware('permission:eta-read')->name('index');
    Route::get('settings', [ADMIN\EtaInvoiceController::class, 'settings'])->middleware('permission:eta-read')->name('settings');
    Route::put('settings', [ADMIN\EtaInvoiceController::class, 'saveSettings'])->middleware('permission:eta-update')->name('settings.save');
    Route::post('sales/{sale}/submit', [ADMIN\EtaInvoiceController::class, 'submit'])->middleware('permission:eta-create')->name('submit');
});

Route::post('subscription-pay', [ADMIN\GatewayPaymentController::class, 'checkoutSubscription'])->name('subscription.pay')->middleware('permission:settings-update');
Route::get('gateway-transactions', [ADMIN\GatewayPaymentController::class, 'index'])->name('gateway.transactions')->middleware('permission:settings-update');

Route::prefix('accounting')->name('accounting.')->middleware('permission:accounting-read')->group(function () {
    Route::get('/', [ADMIN\AccountingController::class, 'index'])->name('index');
    Route::get('vat', [ADMIN\AccountingController::class, 'vat'])->name('vat');
    Route::get('trial-balance', [ADMIN\AccountingController::class, 'trialBalance'])->name('trial-balance');
    Route::post('entries', [ADMIN\AccountingController::class, 'storeEntry'])->name('entries.store')->middleware('permission:accounting-create');
});

    Route::get('analytics', [ADMIN\AnalyticsController::class, 'index'])->name('analytics.index')->middleware('permission:analytics-read');
    Route::get('assistant', [ADMIN\AssistantController::class, 'index'])->name('assistant.index')->middleware('permission:assistant-use');
    Route::post('assistant/ask', [ADMIN\AssistantController::class, 'ask'])->name('assistant.ask')->middleware('permission:assistant-use');
    Route::post('pos/interactions', [ADMIN\PosController::class, 'interactions'])->name('pos.interactions')->middleware('permission:sales-create');
    Route::post('pos/sync', [\App\Http\Controllers\Api\OfflineSyncController::class, 'store'])->name('pos.sync')->middleware('permission:sales-create');

    // Dose labels — طباعة الجرعات كباركود عند البيع
    Route::get('pos/dose-labels/{sale}', [ADMIN\DoseLabelController::class, 'sheet'])->name('pos.dose-labels')->middleware('permission:sales-create');
    Route::get('dose/{payload}', [ADMIN\DoseLabelController::class, 'lookup'])->name('pos.dose.lookup');
    Route::post('dose/lookup', [ADMIN\DoseLabelController::class, 'lookup'])->name('pos.dose.lookup.post')->middleware('permission:sales-create');
    Route::get('live', [ADMIN\LiveController::class, 'index'])->name('live.index')->middleware('permission:live-view');
    Route::get('live/stream', [ADMIN\LiveController::class, 'stream'])->name('live.stream')->middleware('permission:live-view');

    Route::get('profile/two-factor', [ADMIN\TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('profile/two-factor/enable', [ADMIN\TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('profile/two-factor/verify', [ADMIN\TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::post('profile/two-factor/disable', [ADMIN\TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // Quick-create endpoints used by the admin panel forms and the integration workflow.
    Route::get('sales', fn () => redirect()->route('admin.pos.index'))->name('sales.index');
    Route::post('sales', [ADMIN\SaleController::class, 'store'])->name('sales.store')->middleware('permission:sales-create');
    Route::post('purchases', [ADMIN\PurchaseController::class, 'store'])->name('purchases.store')->middleware('permission:purchases-create');
    Route::get('products', [ADMIN\ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [ADMIN\ProductController::class, 'create'])->name('products.create');
    Route::get('products/export', [ADMIN\ProductController::class, 'export'])->name('products.export');
    Route::get('products/{product}', [ADMIN\ProductController::class, 'show'])->name('products.show');
    Route::get('products/{product}/edit', [ADMIN\ProductController::class, 'edit'])->name('products.edit');
    Route::put('products/{product}', [ADMIN\ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{product}', [ADMIN\ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('products', [ADMIN\ProductController::class, 'store'])->name('products.store')->middleware('permission:products-create');
    Route::post('business/upgrade-plan', [ADMIN\SubscriptionController::class, 'upgradePlanForBusiness'])->name('business.upgrade-plan')->middleware('role:superadmin');
});

// Bare-name alias used by the dashboard cache-invalidation flow.
Route::get('dashboard-reports/overall', [ADMIN\DashboardReportController::class, 'overall'])
    ->name('dashboard-reports.overall')
    ->middleware(['auth', 'tenant.check', 'permission:reports-read']);
