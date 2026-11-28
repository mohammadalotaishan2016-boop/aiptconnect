<?php

use Illuminate\Support\Facades\Route;
use Modules\Accounting\Http\Controllers\AccountingController;
use Modules\Accounting\Http\Controllers\AccountingManagerController;
use Modules\Accounting\Http\Controllers\AttachmentController;
use Modules\Accounting\Http\Controllers\BankController;
use Modules\Accounting\Http\Controllers\ClientController;
use Modules\Accounting\Http\Controllers\InvoiceAdderController;
use Modules\Accounting\Http\Controllers\InvoiceController;
use Modules\Accounting\Http\Controllers\InvoiceItemController;
use Modules\Accounting\Http\Controllers\InvoicePaymentController;
use Modules\Accounting\Http\Controllers\IssuerBranchController;
use Modules\Accounting\Http\Controllers\JournalEntryController;
use Modules\Accounting\Http\Controllers\AssociateBillController;
use Modules\Accounting\Http\Controllers\AssociatePaymentController;
use Modules\Accounting\Http\Controllers\PermissionController;
use Modules\Accounting\Http\Controllers\SectionController;
use Modules\Accounting\Http\Controllers\ServiceController;
use Modules\Accounting\Http\Controllers\StatementController;
use Modules\Accounting\Http\Controllers\StatementLineController;

Route::group(['middleware' => 'web', 'accounting.auth'], function () {

// All routes are prefixed with 'accounting' and named 'accounting.'
Route::prefix('accounting')->name('accounting.')->group(function() {



    // Dashboard
    Route::get('/', [AccountingController::class, 'index'])->name('dashboard');
    Route::get('/reports', [AccountingController::class, 'reports'])->name('reports.index');
    
    // Analytics Dashboard (Manager/Admin only)
    Route::get('/analytics/dashboard', [AccountingController::class, 'analyticsDashboard'])
        ->name('analytics.dashboard')
        ->middleware('permission:accounting.analytics.dashboard.view');
    Route::get('/test-badges', function() {
        return view('accounting::test-badges');
    })->name('test-badges')->middleware('permission:accounting.dashboard.view');

    // --- Clients ---
    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('clients/export', [ClientController::class, 'export'])->name('clients.export');
    Route::post('clients/importClients', [ClientController::class, 'importClients'])->name('clients.importClients');
    Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    Route::post('clients/{id}/restore', [ClientController::class, 'restore'])->name('clients.restore');

    // Client Relationships
    Route::get('clients/{client}/invoices', [ClientController::class, 'getInvoices'])->name('clients.invoices.index');
    Route::get('clients/{client}/statements', [ClientController::class, 'getStatements'])->name('clients.statements.index');
    Route::post('clients/{client}/attachments', [ClientController::class, 'attachAttachment'])->name('clients.attachments.store');
    Route::get('clients/{client}/attachments', [ClientController::class, 'getAttachments'])->name('clients.attachments.index');
    Route::post('/clients/import',[ClientController::class, 'import'])->name('clients.import');

    // Redirect singular URL to plural (so /accounting/client/1/attachments works)
    Route::get('client/{client}/attachments', function (\Modules\Accounting\Entities\Client $client) {
        return redirect()->route('accounting.clients.attachments.index', $client, 301);
    })->middleware('permission:accounting.attachments.view');



    // --- Sections ---
    Route::get('sections', [SectionController::class, 'index'])->name('sections.index');
    Route::get('sections/create', [SectionController::class, 'create'])->name('sections.create');
    Route::post('sections', [SectionController::class, 'store'])->name('sections.store');
    Route::get('sections/{section}', [SectionController::class, 'show'])->name('sections.show');
    Route::get('sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');

    // Section Relationships
    Route::get('sections/{section}/services', [SectionController::class, 'getServices'])->name('sections.services.index');
    Route::get('sections/{section}/invoice-items', [SectionController::class, 'getInvoiceItems'])->name('sections.invoice_items.index');

    // --- Issuer Branches ---
    Route::get('issuer-branches', [IssuerBranchController::class, 'index'])->name('issuer_branches.index');
    Route::get('issuer-branches/create', [IssuerBranchController::class, 'create'])->name('issuer_branches.create');
    Route::post('issuer-branches', [IssuerBranchController::class, 'store'])->name('issuer_branches.store');
    Route::get('issuer-branches/{issuer_branch}', [IssuerBranchController::class, 'show'])->name('issuer_branches.show');
    Route::get('issuer-branches/{issuer_branch}/edit', [IssuerBranchController::class, 'edit'])->name('issuer_branches.edit');
    Route::put('issuer-branches/{issuer_branch}', [IssuerBranchController::class, 'update'])->name('issuer_branches.update');
    Route::delete('issuer-branches/{issuer_branch}', [IssuerBranchController::class, 'destroy'])->name('issuer_branches.destroy');

    // --- Journal entries (general ledger) ---
    Route::get('journal-entries', [JournalEntryController::class, 'index'])->name('journal_entries.index');
    Route::get('journal-entries/create', [JournalEntryController::class, 'create'])->name('journal_entries.create');
    Route::post('journal-entries', [JournalEntryController::class, 'store'])->name('journal_entries.store');

    // --- Associate AP (bills from international associates, payments per line) ---
    Route::post('associate-bills/{associate_bill}/attachments', [AssociateBillController::class, 'attachAttachment'])->name('associate_bills.attachments.store');
    Route::resource('associate-bills', AssociateBillController::class);
    Route::resource('associate-payments', AssociatePaymentController::class)->only(['index', 'create', 'store', 'show']);

    // --- Services ---
    Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    // Service Relationships
    Route::get('services/{service}/section', [ServiceController::class, 'getSection'])->name('services.section.show');
    Route::get('services/{service}/invoice-items', [ServiceController::class, 'getInvoiceItems'])->name('services.invoice_items.index');

    // --- Official Fees (CRUD 1) ---
    Route::get('official-fees', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'index'])->name('official_fees.index');
    Route::get('services/{service}/official-fees', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'indexForService'])->name('official_fees.service_index');
    Route::get('services/{service}/official-fees/create', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'create'])->name('official_fees.create');
    Route::post('services/{service}/official-fees', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'store'])->name('official_fees.store');
    Route::get('services/{service}/official-fees/{official_fee}', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'show'])->name('official_fees.show');
    Route::get('services/{service}/official-fees/{official_fee}/edit', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'edit'])->name('official_fees.edit');
    Route::put('services/{service}/official-fees/{official_fee}', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'update'])->name('official_fees.update');
    Route::delete('services/{service}/official-fees/{official_fee}', [\Modules\Accounting\Http\Controllers\OfficialFeeController::class, 'destroy'])->name('official_fees.destroy');

    // --- Attorney Fees (CRUD 2) ---
    Route::get('attorney-fees', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'feeSchedulesIndex'])->name('fee_schedules.index');
    Route::get('services/{service}/fees', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'index'])->name('services.fees.index');
    Route::get('services/{service}/fees/create', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'create'])->name('services.fees.create');
    Route::post('services/{service}/fees', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'store'])->name('services.fees.store');
    Route::get('services/{service}/fees/{fee}', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'show'])->name('services.fees.show');
    Route::get('services/{service}/fees/{fee}/edit', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'edit'])->name('services.fees.edit');
    Route::put('services/{service}/fees/{fee}', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'update'])->name('services.fees.update');
    Route::delete('services/{service}/fees/{fee}', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'destroy'])->name('services.fees.destroy');

    // API: get applicable fee for client + service (invoice create-with-items)
    Route::get('invoices/applicable-fee', [\Modules\Accounting\Http\Controllers\ServiceFeeController::class, 'getApplicableFee'])->name('invoices.applicable_fee');

    // --- Invoices ---
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/create-with-items', [InvoiceController::class, 'createWithItems'])->name('invoices.create_with_items');
    Route::post('invoices/store-with-items', [InvoiceController::class, 'storeWithItems'])->name('invoices.store_with_items');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::put('invoices/{invoice}/update-with-items', [InvoiceController::class, 'updateWithItems'])->name('invoices.update_with_items');
    Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::post('invoices/{id}/restore', [InvoiceController::class, 'restore'])->name('invoices.restore');

    // Currency API
    Route::get('fetch-currencies', [InvoiceController::class, 'fetchCurrencies'])->name('fetch_currencies');

    // Invoice Status Updates
    Route::put('invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoices.update_status');
    Route::post('invoices/{invoice}/mark-issued', [InvoiceController::class, 'markAsIssued'])->name('invoices.mark-as-issued');
    Route::post('invoices/{invoice}/mark-paid', [InvoiceController::class, 'markAsPaid'])->name('invoices.mark-as-paid');
    Route::post('invoices/{invoice}/mark-cancelled', [InvoiceController::class, 'markAsCancelled'])->name('invoices.mark-as-cancelled');

    // Invoice Relationships
    Route::get('invoices/{invoice}/client', [InvoiceController::class, 'getClient'])->name('invoices.client.show');
    Route::get('invoices/{invoice}/invoice-items', [InvoiceController::class, 'getInvoiceItems'])->name('invoices.invoice_items.index');
    Route::get('invoices/{invoice}/adders', [InvoiceController::class, 'getAdders'])->name('invoices.adders.index');
    Route::get('invoices/{invoice}/payments', [InvoiceController::class, 'getPayments'])->name('invoices.payments.index');
    Route::get('invoices/{invoice}/statement-lines', [InvoiceController::class, 'getStatementLines'])->name('invoices.statement_lines.index');
    Route::post('invoices/{invoice}/attachments', [InvoiceController::class, 'attachAttachment'])->name('invoices.attachments.store');
    Route::get('invoices/{invoice}/attachments', [InvoiceController::class, 'getAttachments'])->name('invoices.attachments.index');

    // --- Invoice Items ---
    Route::get('invoice-items', [InvoiceItemController::class, 'index'])->name('invoice_items.index');
    Route::get('invoices/{invoice}/invoice-items/create', [InvoiceItemController::class, 'create'])->name('invoices.invoice_items.create');
    Route::post('invoices/{invoice}/invoice-items', [InvoiceItemController::class, 'store'])->name('invoices.invoice_items.store');
    Route::get('invoice-items/{invoiceItem}', [InvoiceItemController::class, 'show'])->name('invoice_items.show');
    Route::get('invoice-items/{invoiceItem}/edit', [InvoiceItemController::class, 'edit'])->name('invoice_items.edit');
    Route::put('invoice-items/{invoiceItem}', [InvoiceItemController::class, 'update'])->name('invoice_items.update');
    Route::delete('invoice-items/{invoiceItem}', [InvoiceItemController::class, 'destroy'])->name('invoice_items.destroy');

    // Invoice Item Relationships
    Route::get('invoice-items/{invoiceItem}/invoice', [InvoiceItemController::class, 'getInvoice'])->name('invoice_items.invoice.show');
    Route::get('invoice-items/{invoiceItem}/section', [InvoiceItemController::class, 'getSection'])->name('invoice_items.section.show');
    Route::get('invoice-items/{invoiceItem}/service', [InvoiceItemController::class, 'getService'])->name('invoice_items.service.show');

    // --- Invoice Adders ---
    Route::get('invoice-adders', [InvoiceAdderController::class, 'index'])->name('invoice_adders.index');
    Route::get('invoices/{invoice}/adders/create', [InvoiceAdderController::class, 'create'])->name('invoices.adders.create');
    Route::post('invoices/{invoice}/adders', [InvoiceAdderController::class, 'store'])->name('invoices.adders.store');
    Route::get('invoice-adders/{invoiceAdder}', [InvoiceAdderController::class, 'show'])->name('invoice_adders.show');
    Route::get('invoice-adders/{invoiceAdder}/edit', [InvoiceAdderController::class, 'edit'])->name('invoice_adders.edit');
    Route::put('invoice-adders/{invoiceAdder}', [InvoiceAdderController::class, 'update'])->name('invoice_adders.update');
    Route::delete('invoice-adders/{invoiceAdder}', [InvoiceAdderController::class, 'destroy'])->name('invoice_adders.destroy');

    // Invoice Adder Relationships
    Route::get('invoice-adders/{invoiceAdder}/invoice', [InvoiceAdderController::class, 'getInvoice'])->name('invoice_adders.invoice.show');

    // --- Invoice Payments ---
    Route::get('invoice-payments', [InvoicePaymentController::class, 'index'])->name('invoice_payments.index');
    Route::get('invoice-payments/export', [InvoicePaymentController::class, 'export'])->name('invoice_payments.export');
    Route::get('invoice-payments/create', [InvoicePaymentController::class, 'createGeneral'])->name('invoice_payments.create');
    Route::get('invoice-payments/search-invoices', [InvoicePaymentController::class, 'searchInvoicesForPayment'])->name('invoice_payments.search_invoices');
    Route::post('invoice-payments', [InvoicePaymentController::class, 'storeGeneral'])->name('invoice_payments.store');
    Route::get('invoice-payments/bulk/clients', [InvoicePaymentController::class, 'searchClientsForBulk'])->name('invoice_payments.bulk_clients');
    Route::get('invoice-payments/bulk', [InvoicePaymentController::class, 'createBulk'])->name('invoice_payments.create_bulk');
    Route::post('invoice-payments/bulk', [InvoicePaymentController::class, 'storeBulk'])->name('invoice_payments.store_bulk');
    Route::get('invoices/{invoice}/payments/create', [InvoicePaymentController::class, 'create'])->name('invoices.payments.create');
    Route::post('invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])->name('invoices.payments.store');
    Route::get('invoice-payments/{invoicePayment}', [InvoicePaymentController::class, 'show'])->name('invoice_payments.show');
    Route::get('invoice-payments/{invoicePayment}/edit', [InvoicePaymentController::class, 'edit'])->name('invoice_payments.edit');
    Route::put('invoice-payments/{invoicePayment}', [InvoicePaymentController::class, 'update'])->name('invoice_payments.update');
    Route::delete('invoice-payments/{invoicePayment}', [InvoicePaymentController::class, 'destroy'])->name('invoice_payments.destroy');

    // Invoice Payment Relationships
    Route::get('invoice-payments/{invoicePayment}/invoice', [InvoicePaymentController::class, 'getInvoice'])->name('invoice_payments.invoice.show');

    // --- Attachments (Polymorphic) ---
    Route::get('attachments', [AttachmentController::class, 'allAttachments'])->name('attachments.all');
    Route::get('{attachableType}/{attachableId}/attachments', [AttachmentController::class, 'index'])->name('attachments.index');
    Route::get('{attachableType}/{attachableId}/attachments/create', [AttachmentController::class, 'create'])->name('attachments.create');
    Route::post('{attachableType}/{attachableId}/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');

    // --- Statements ---
    Route::get('statements', [StatementController::class, 'index'])->name('statements.index');
    Route::get('statements/create', [StatementController::class, 'create'])->name('statements.create');
    Route::post('statements', [StatementController::class, 'store'])->name('statements.store');
    Route::get('statements/{statement}', [StatementController::class, 'show'])->name('statements.show');
    Route::get('statements/{statement}/edit', [StatementController::class, 'edit'])->name('statements.edit');
    Route::put('statements/{statement}', [StatementController::class, 'update'])->name('statements.update');
    Route::delete('statements/{statement}', [StatementController::class, 'destroy'])->name('statements.destroy');
    Route::match(['get', 'post'], 'statements/{statement}/export-excel', [StatementController::class, 'exportExcel'])->name('statements.export-excel');
    Route::match(['get', 'post'], 'statements/{statement}/export-atb', [StatementController::class, 'exportATB'])->name('statements.export-atb');
    Route::get('statements/{statement}/export-atb-pdf', [StatementController::class, 'exportATB_PDF'])->name('statements.export-atb-pdf');

    // Statement Relationships
    Route::get('statements/{statement}/client', [StatementController::class, 'getClient'])->name('statements.client.show');
    Route::get('statements/{statement}/country', [StatementController::class, 'getCountry'])->name('statements.country.show');
    Route::get('statements/{statement}/statement-lines', [StatementController::class, 'getStatementLines'])->name('statements.statement_lines.index');
    Route::post('statements/{statement}/attachments', [StatementController::class, 'attachAttachment'])->name('statements.attachments.store');
    Route::get('statements/{statement}/attachments', [StatementController::class, 'getAttachments'])->name('statements.attachments.index');

    // --- Statement Lines ---
    Route::get('statements/{statement}/statement-lines/create', [StatementLineController::class, 'create'])->name('statements.statement_lines.create');
    Route::post('statements/{statement}/statement-lines', [StatementLineController::class, 'store'])->name('statements.statement_lines.store');
    Route::get('statement-lines/{statementLine}', [StatementLineController::class, 'show'])->name('statement_lines.show');
    Route::get('statement-lines/{statementLine}/edit', [StatementLineController::class, 'edit'])->name('statement_lines.edit');
    Route::put('statement-lines/{statementLine}', [StatementLineController::class, 'update'])->name('statement_lines.update');
    Route::delete('statement-lines/{statementLine}', [StatementLineController::class, 'destroy'])->name('statement_lines.destroy');

    // Statement Line Relationships
    Route::get('statement-lines/{statementLine}/statement', [StatementLineController::class, 'getStatement'])->name('statement_lines.statement.show');
    Route::get('statement-lines/{statementLine}/invoice', [StatementLineController::class, 'getInvoice'])->name('statement_lines.invoice.show');

    // --- Reports Routes ---
    Route::prefix('reports')->name('reports.')->group(function() {
        Route::get('/', [AccountingController::class, 'reports'])->name('index');
        Route::get('financial', [AccountingController::class, 'financialReports'])->name('financial');
        Route::get('clients', [AccountingController::class, 'clientReports'])->name('clients');
        Route::get('invoices', [AccountingController::class, 'invoiceReports'])->name('invoices');
        Route::get('invoices/export', [AccountingController::class, 'exportInvoiceReports'])->name('invoices.export');
        Route::get('payments', [AccountingController::class, 'paymentReports'])->name('payments');
    });

    // --- Financial Reports ---
    Route::get('financial-reports/general-ledger', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'generalLedger'])->name('financial-reports.general-ledger');
    Route::get('financial-reports/trial-balance', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'trialBalance'])->name('financial-reports.trial-balance');
    Route::get('financial-reports/balance-sheet', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'balanceSheet'])->name('financial-reports.balance-sheet');
    Route::get('financial-reports/profit-loss-statement', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'profitLossStatement'])->name('financial-reports.profit-loss-statement');
    Route::get('financial-reports/income-statement', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'incomeStatement'])->name('financial-reports.income-statement');
    Route::get('financial-reports/cash-flow', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'cashFlow'])->name('financial-reports.cash-flow');
    Route::get('financial-reports/accounts-receivable-aging', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'accountsReceivableAging'])->name('financial-reports.accounts-receivable-aging');
    Route::get('financial-reports/accounts-payable-aging', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'accountsPayableAging'])->name('financial-reports.accounts-payable-aging');
    Route::get('financial-reports/sales', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'sales'])->name('financial-reports.sales');
    Route::get('financial-reports/expenses', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'expenses'])->name('financial-reports.expenses');
    Route::get('financial-reports/tax', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'tax'])->name('financial-reports.tax');
    Route::get('financial-reports/invoice-summary', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'invoiceSummary'])->name('financial-reports.invoice-summary');
    Route::get('financial-reports/client-statement', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'clientStatement'])->name('financial-reports.client-statement');
    Route::get('financial-reports/department-summary', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'departmentSummary'])->name('financial-reports.department-summary');
    Route::get('financial-reports/period-summary', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'periodSummary'])->name('financial-reports.period-summary');
    Route::get('financial-reports/custom', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'custom'])->name('financial-reports.custom');
    Route::get('financial-reports/aging-report', [\Modules\Accounting\Http\Controllers\FinancialReportController::class, 'agingReport'])->name('financial-reports.aging-report');

    // --- Analytics Routes ---
    Route::prefix('analytics')->name('analytics.')->group(function() {
        Route::get('dashboard', [AccountingController::class, 'analyticsDashboard'])
            ->name('dashboard')
            ->middleware('permission:accounting.analytics.dashboard.view');
    });

    Route::get('/reports/clients/pdf', [AccountingController::class, 'exportClientsPDF'])
    ->name('reports.clients.pdf');
    // --- Settings Routes ---
    Route::prefix('settings')->name('settings.')->group(function() {
        Route::get('/', [AccountingController::class, 'settings'])->name('index');
    });

    // --- User Management Routes ---
    Route::prefix('users')->name('users.')->group(function() {
        Route::get('/', [AccountingController::class, 'userManagement'])->name('index');
    });

    // --- Audit Routes ---
    Route::prefix('audit')->name('audit.')->group(function() {
        Route::get('/', [AccountingController::class, 'auditLog'])->name('index');
    });

    // --- Permission Management Routes ---
    Route::prefix('permissions')->name('permissions.')->group(function() {
        Route::get('/', [PermissionController::class, 'index'])->name('index');
        Route::get('roles', [PermissionController::class, 'roles'])->name('roles');
        Route::post('roles', [PermissionController::class, 'createRole'])->name('roles.create');
        Route::put('roles/{role}/permissions', [PermissionController::class, 'updateRolePermissions'])->name('roles.permissions');
        Route::delete('roles/{role}', [PermissionController::class, 'deleteRole'])->name('roles.delete');
        Route::get('users', [PermissionController::class, 'users'])->name('users');
        Route::put('users/{user}/roles', [PermissionController::class, 'updateUserRoles'])->name('users.roles');
        Route::get('analytics', [PermissionController::class, 'analytics'])->name('analytics');
        Route::get('audit', [PermissionController::class, 'audit'])->name('audit');
        
        // Employee Management Routes
        Route::get('employee-management', [PermissionController::class, 'employeeManagement'])->name('employee-management');
        Route::post('employees', [PermissionController::class, 'createEmployee'])->name('employees.create');
        Route::put('employees/{user}/roles', [PermissionController::class, 'updateEmployeeRoles'])->name('employees.roles');
        Route::post('access-requests/{requestId}/approve', [PermissionController::class, 'approveAccessRequest'])->name('access-requests.approve');
        Route::post('access-requests/{requestId}/reject', [PermissionController::class, 'rejectAccessRequest'])->name('access-requests.reject');
    });

    // --- Accounting Manager Routes ---
    Route::prefix('manager')->name('manager.')->group(function () {
        Route::get('dashboard', [AccountingManagerController::class, 'dashboard'])->name('dashboard');
        Route::get('employees', [AccountingManagerController::class, 'employees'])->name('employees');
        Route::get('employees/create', [AccountingManagerController::class, 'createEmployee'])->name('employees.create');
        Route::post('employees', [AccountingManagerController::class, 'storeEmployee'])->name('employees.store');
        Route::get('employees/{employee}', [AccountingManagerController::class, 'showEmployee'])->name('employees.show');
        Route::get('employees/{employee}/edit', [AccountingManagerController::class, 'editEmployee'])->name('employees.edit');
        Route::put('employees/{employee}', [AccountingManagerController::class, 'updateEmployee'])->name('employees.update');
        Route::post('employees/assign', [AccountingManagerController::class, 'assignEmployee'])->name('employees.assign');
        Route::delete('employees/{employee}/unassign', [AccountingManagerController::class, 'unassignEmployee'])->name('employees.unassign');
        Route::get('employees/{employee}/performance', [AccountingManagerController::class, 'employeePerformance'])->name('employees.performance');
        Route::get('approval-queue', [AccountingManagerController::class, 'approvalQueue'])->name('approval-queue');
        Route::post('approve-transaction', [AccountingManagerController::class, 'approveTransaction'])->name('approve-transaction');
    });
Route::resource('banks', BankController::class)->names([
    'index'   => 'banks.index',
    'create'  => 'banks.create',
    'store'   => 'banks.store',
    'edit'    => 'banks.edit',
    'update'  => 'banks.update',
    'destroy' => 'banks.destroy',
]);


});});


