<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Modules\TradeMarks\Http\Controllers\TradeMarksController;
use Modules\TradeMarks\Http\Controllers\ApplicantController;
use Modules\TradeMarks\Http\Controllers\AssociatesController;
use Modules\TradeMarks\Http\Controllers\ClientsController;
use Modules\TradeMarks\Http\Controllers\ProceduresController;
use Modules\TradeMarks\Http\Controllers\RequirmentsController;
use Modules\TradeMarks\Http\Controllers\NiceClassificationController;
use Modules\TradeMarks\Http\Controllers\ProductsRecogniserController;
use Modules\TradeMarks\Http\Controllers\AuditLogController;
use Modules\TradeMarks\Http\Controllers\MethodesController;
use Modules\TradeMarks\Http\Controllers\TrademarksDashboardController;
use Modules\TradeMarks\Http\Controllers\POAController;
use Modules\TradeMarks\Http\Controllers\TradeMarksHomeController;
use Modules\TradeMarks\Http\Controllers\TrademarkEmailSyncController;
use Modules\TradeMarks\Http\Controllers\TrademarkStatisticsController;

Route::prefix('trademarks')->middleware(['web', 'auth'])->group(function() {
    
    // Home Dashboard (Role-based)
    Route::get('/home', [TradeMarksHomeController::class, 'index'])->name('trademarks.home');
    Route::get('/', [TradeMarksHomeController::class, 'index'])->name('trademarks.index');
    
    // Dashboard
    Route::get('/dashboard', [TrademarksDashboardController::class, 'index'])->name('trademarks.dashboard');
    Route::get('/chart-data', [TrademarksDashboardController::class, 'getChartData'])->name('trademarks.chartData');

    // Statistics (month x country counts, Excel workbook export)
    Route::get('/statistics', [TrademarkStatisticsController::class, 'index'])->name('trademarks.statistics.index');
    Route::get('/statistics/export', [TrademarkStatisticsController::class, 'export'])->name('trademarks.statistics.export');
    Route::get('/statistics/records', [TrademarkStatisticsController::class, 'records'])->name('trademarks.statistics.records');
    Route::get('/statistics/relations', [TrademarkStatisticsController::class, 'relations'])->name('trademarks.statistics.relations');
    Route::get('/statistics/relations/export', [TrademarkStatisticsController::class, 'relationsExport'])->name('trademarks.statistics.relations.export');
    Route::post('/statistics/assistant', [TrademarkStatisticsController::class, 'assistant'])
        ->middleware('throttle:30,1')
        ->name('trademarks.statistics.assistant');
    
    // Trademarks CRUD
    Route::prefix('trademarkstkts')->group(function() {
        Route::get('/', [TradeMarksController::class, 'index'])->name('trademarkstkts.index');
        Route::get('/pending', [TradeMarksController::class, 'pending'])->name('trademarkstkts.pending')->middleware('permission:trademark-pending-list');
        Route::get('/pending/clients', [TradeMarksController::class, 'pendingClientSearch'])->name('trademarkstkts.pending.clients')->middleware('permission:trademark-pending-list');
        Route::match(['post', 'patch'], '/pending-field/{id}', [TradeMarksController::class, 'patchPendingField'])
            ->name('trademarkstkts.pending-field')->middleware('permission:trademark-approve');
        Route::post('/approve/{id}', [TradeMarksController::class, 'approve'])->name('trademarkstkts.approve')->middleware('permission:trademark-approve');
        Route::post('/reject/{id}', [TradeMarksController::class, 'reject'])->name('trademarkstkts.reject')->middleware('permission:trademark-approve');
        Route::post('/verify/{id}', [TradeMarksController::class, 'verify'])->name('trademarkstkts.verify')->middleware('permission:trademark-verify');
        Route::post('/unverify/{id}', [TradeMarksController::class, 'unverify'])->name('trademarkstkts.unverify')->middleware('permission:trademark-verify');

        // Ticket Documents (secure, ticket-scoped)
        Route::get('/{id}/files', [TradeMarksController::class, 'filesIndex'])->name('trademarkstkts.files.index');
        Route::post('/{id}/files', [TradeMarksController::class, 'filesStore'])->name('trademarkstkts.files.store');
        Route::get('/{id}/files/{fileId}/download', [TradeMarksController::class, 'filesDownload'])->name('trademarkstkts.files.download');
        Route::delete('/{id}/files/{fileId}', [TradeMarksController::class, 'filesDestroy'])->name('trademarkstkts.files.destroy');
        
        // Soft delete management routes
        Route::get('/trashed', [TradeMarksController::class, 'trashed'])->name('trademarkstkts.trashed')->middleware('permission:trademark-trash-list|trademark-approve');
        Route::post('/restore/{id}', [TradeMarksController::class, 'restore'])->name('trademarkstkts.restore')->middleware('permission:trademark-restore|trademark-approve');
        Route::delete('/force-delete/{id}', [TradeMarksController::class, 'forceDelete'])->name('trademarkstkts.forceDelete')->middleware('permission:trademark-force-delete');
        Route::post('/soft-delete/{id}', [TradeMarksController::class, 'softDelete'])->name('trademarkstkts.softDelete')->middleware('permission:trademark-soft-delete|trademark-approve');
        Route::get('/renewals', [TradeMarksController::class, 'renewals'])->name('trademarkstkts.renewals');
        Route::post('/renewals/mark-done/{id}', [TradeMarksController::class, 'markRenewalDone'])->name('trademarkstkts.renewals.markDone');
        Route::get('download', [TradeMarksController::class, 'download'])->name('trademarkstkts.download');
        Route::get('/tkt_questions', [TradeMarksController::class, 'tkt_questions'])->name('tkt_questions');
        Route::get('/add', [TradeMarksController::class, 'create'])->name('trademarkstkts.create');
        Route::post('/store', [TradeMarksController::class, 'store'])->name('trademarkstkts.store');
        Route::get('/show/{id}', [TradeMarksController::class, 'show'])->name('trademarkstkts.show');
        Route::get('/nice-goods/search', [TradeMarksController::class, 'instructionSheetGoodsSearch'])->name('trademarkstkts.instruction-sheet.goods-search');
        Route::get('/{id}/instruction-sheet', [TradeMarksController::class, 'instructionSheetForm'])->name('trademarkstkts.instruction-sheet');
        Route::post('/{id}/instruction-sheet', [TradeMarksController::class, 'instructionSheetPdf'])->name('trademarkstkts.instruction-sheet.pdf');
        Route::get('/audit-logs/{id}', [TradeMarksController::class, 'getAuditLogs'])->name('trademarkstkts.audit-logs');
        Route::patch('/update/{id}', [TradeMarksController::class, 'update'])->name('trademarkstkts.update');
        Route::post('/{id}/status-deadlines/{deadlineId}/done', [TradeMarksController::class, 'markStatusDeadlineDone'])
            ->name('trademarkstkts.status-deadlines.done');
        Route::delete('/destroy/{id}', [TradeMarksController::class, 'destroy'])->name('trademarkstkts.destroy');
        Route::post('/fileUploadPost', [TradeMarksController::class, 'fileUploadPost'])->name('fileUploadPost');
        
        // Legacy history attachment download (secure + ticket-scoped)
        Route::get('/{id}/history/{historyId}/download', [TradeMarksController::class, 'historyDownload'])
            ->name('trademarkstkts.history.download');
        Route::get('/report', [TradeMarksController::class, 'report'])->name('trademarkstkts.report');
        Route::post('/excel', [TradeMarksController::class, 'excel'])->name('trademarkstkts.excel');
        Route::post('/pdf', [TradeMarksController::class, 'pdf'])->name('trademarkstkts.pdf');
        Route::get('/request_report', [TradeMarksController::class, 'request_report'])->name('trademarkstkts.request_report');
        Route::get('/actions_timeline_report', [TradeMarksController::class, 'actions_timeline_report'])->name('trademarkstkts.actions_timeline_report');
        Route::get('/actions_timeline_result', [TradeMarksController::class, 'actions_timeline_result'])->name('trademarkstkts.actions_timeline_result');
        Route::get('/actions_timeline_export_excel', [TradeMarksController::class, 'actions_timeline_export_excel'])->name('trademarkstkts.actions_timeline_export_excel');
        Route::get('/actions_timeline_export_pdf', [TradeMarksController::class, 'actions_timeline_export_pdf'])->name('trademarkstkts.actions_timeline_export_pdf');
        
        // Client Trademark Export Routes
        Route::get('/client-export-form', [TradeMarksController::class, 'clientExportForm'])->name('trademarkstkts.client-export-form');
        Route::post('/client-export-preview', [TradeMarksController::class, 'clientExportPreview'])->name('trademarkstkts.client-export-preview');
        Route::post('/export-client', [TradeMarksController::class, 'exportClientTrademarks'])->name('trademarkstkts.export-client');
        
        // Add request
        Route::get('/add-request/{id}', [TradeMarksController::class, 'addRequest'])->name('trademarkstkts.add_request');
        
        // Scanner sync
        Route::get('/trademarkstktspython', [TradeMarksController::class, 'trademarkstktspython'])->name('trademarkstkts.trademarkstktspython');
        
        // Breached/Deadline routes
        Route::get('/brachedtrademarkstkts_view', [TradeMarksController::class, 'brachedtrademarkstkts_view'])->name('trademarkstkts.brachedtrademarkstkts_view');
        Route::get('/brachedtrademarkstkts', [TradeMarksController::class, 'brachedtrademarkstkts'])->name('trademarkstkts.brachedtrademarkstkts');
        Route::get('/passed-deadline-trademarkstkts/{id}', [TradeMarksController::class, 'passeddeadlinetrademarkstkts'])->name('trademarkstkts.passeddeadlinetrademarkstkts');
        
        // Folders
        Route::get('/folders/{id}', [TradeMarksController::class, 'folders'])->name('trademarkstkts.folders');
        
        // Empty
        Route::get('/empty', [TradeMarksController::class, 'empty'])->name('trademarkstkts.empty');
    });
    
    // Applicants Management
    Route::name('trademarks.')->group(function () {
        Route::resource('applicants', ApplicantController::class);
        Route::get('applicants/trashed/index', [ApplicantController::class, 'trashed'])->name('applicants.trashed');
        Route::post('applicants/{id}/restore', [ApplicantController::class, 'restore'])->name('applicants.restore');
        Route::delete('applicants/{id}/force-delete', [ApplicantController::class, 'forceDelete'])->name('applicants.forceDelete');
        Route::get('applicants/consolidate', [ApplicantController::class, 'showConsolidationForm'])->name('applicants.consolidate');
        Route::post('applicants/consolidate', [ApplicantController::class, 'consolidateApplicants'])->name('applicants.consolidate.store');
    });
    
    // Associates Management
    Route::resource('associates', AssociatesController::class);
    Route::get('associates/trashed/index', [AssociatesController::class, 'trashed'])->name('associates.trashed');
    Route::post('associates/{id}/restore', [AssociatesController::class, 'restore'])->name('associates.restore');
    Route::delete('associates/{id}/force-delete', [AssociatesController::class, 'forceDelete'])->name('associates.forceDelete');
    Route::post('associates/consolidate', [AssociatesController::class, 'consolidate'])->name('associates.consolidate');
    
    // Clients Management
    // Specific routes must come BEFORE resource routes to avoid conflicts
    Route::get('clients/consolidate', [ClientsController::class, 'showConsolidationForm'])->name('clients.consolidate');
    Route::post('clients/consolidate', [ClientsController::class, 'consolidateClients'])->name('clients.consolidate.merge');
    Route::get('clients/trashed/index', [ClientsController::class, 'trashed'])->name('clients.trashed');
    Route::get('clients/country-filteration', [ClientsController::class, 'countryFilteration'])->name('clients.country-filteration');
    Route::get(
            'clients/country-filteration-data',
            [ClientsController::class, 'countryFilterationData']
        )->name('clients.country.filteration.data');    
    
    // Resource route
    Route::resource('clients', ClientsController::class);
    
    // Routes with {id} parameter - must come AFTER resource route
    Route::post('clients/{id}/restore', [ClientsController::class, 'restore'])->name('clients.restore');
    Route::delete('clients/{id}/force-delete', [ClientsController::class, 'forceDelete'])->name('clients.forceDelete');
    Route::get('clients/{id}/statistics', [ClientsController::class, 'statistics'])->name('clients.statistics');
    Route::get('clients/{id}/country-analysis', [ClientsController::class, 'countryAnalysis'])->name('clients.country-analysis-by-id');
    Route::get('clients/{id}/professional-report', [ClientsController::class, 'generateProfessionalReport'])->name('clients.professional-report');
    Route::get('clients/{id}/print-report', [ClientsController::class, 'printReport'])->name('clients.print-report');
    Route::get('clients/{id}/send-report', [ClientsController::class, 'sendReport'])->name('clients.send-report');
    Route::get('clients/{id}/sendtoclient', [ClientsController::class, 'sendtoclient'])->name('clients.sendtoclient');
    Route::post('clients/sendtoclientaction', [ClientsController::class, 'sendtoclientaction'])->name('clients.sendtoclientaction');
    Route::delete('clients/{id}/delete', [ClientsController::class, 'destroy'])->name('clients.delete');
    
    // Procedures Management
    Route::get('procedures/consolidate', [ProceduresController::class, 'showConsolidationForm'])->name('procedures.consolidate');
    Route::post('procedures/consolidate', [ProceduresController::class, 'consolidateProcedures'])->name('procedures.consolidate.merge');
    Route::resource('procedures', ProceduresController::class);
    Route::get('procedures/trashed/index', [ProceduresController::class, 'trashed'])->name('procedures.trashed');
    Route::post('procedures/{id}/restore', [ProceduresController::class, 'restore'])->name('procedures.restore');
    Route::delete('procedures/{id}/force-delete', [ProceduresController::class, 'forceDelete'])->name('procedures.forceDelete');
    
    // Requirements Management
    // Custom routes BEFORE resource routes to avoid conflicts
    Route::get('requirments/select', [RequirmentsController::class, 'select'])->name('requirments.select');
    Route::get('requirments/result', [RequirmentsController::class, 'result'])->name('requirments.result');
    Route::get('requirments/trashed/index', [RequirmentsController::class, 'trashed'])->name('requirments.trashed');
    Route::post('requirments/{id}/restore', [RequirmentsController::class, 'restore'])->name('requirments.restore');
    Route::delete('requirments/{id}/force-delete', [RequirmentsController::class, 'forceDelete'])->name('requirments.forceDelete');
    Route::get('requirments/{id}/pdf', [RequirmentsController::class, 'pdf'])->name('requirments.pdf');
    Route::post('requirments/approve/{id}', [RequirmentsController::class, 'approve'])->name('trademarks.requirments.approve');
    Route::post('requirments/disapprove/{id}', [RequirmentsController::class, 'disapprove'])->name('trademarks.requirments.disapprove');
    Route::resource('requirments', RequirmentsController::class);
    
    // Nice Classification
    Route::prefix('nice-classification')->group(function() {
        Route::get('/', [NiceClassificationController::class, 'index'])->name('nice-classification.index');
        Route::get('/search', [NiceClassificationController::class, 'search'])->name('nice-classification.search');
        Route::post('/search', [NiceClassificationController::class, 'searchProducts'])->name('nice-classification.searchProducts');
        Route::get('/show/{class}', [NiceClassificationController::class, 'show'])->name('nice-classification.show');
        Route::post('/bulk-search', [NiceClassificationController::class, 'bulkSearch'])->name('nice-classification.bulk-search');
    });
    
    // Product Recogniser
    Route::prefix('recogniser')->group(function() {
        Route::get('/', [ProductsRecogniserController::class, 'index'])->name('recogniser.index');
        Route::get('/dashboard', [ProductsRecogniserController::class, 'index'])->name('recogniser.dashboard');
        Route::get('/word-search', [ProductsRecogniserController::class, 'wordSearchForm'])->name('recogniser.word-search');
        Route::post('/word-search', [ProductsRecogniserController::class, 'processWordSearch'])->name('recogniser.search');
        Route::get('/excel-upload', [ProductsRecogniserController::class, 'excelUploadForm'])->name('recogniser.excel-upload');
        Route::post('/excel-search', [ProductsRecogniserController::class, 'processExcelSearch'])->name('recogniser.excel-search');
        Route::post('/import-excel', [ProductsRecogniserController::class, 'import'])->name('recogniser.import-excel');
        Route::get('/excel-preview', [ProductsRecogniserController::class, 'importView'])->name('recogniser.excel-preview');
        Route::get('/statistics', [ProductsRecogniserController::class, 'getStatistics'])->name('recogniser.statistics');
        Route::get('/selection-history', [ProductsRecogniserController::class, 'index'])->name('recogniser.selection-history');
        Route::get('/enhanced-search', [ProductsRecogniserController::class, 'wordSearchForm'])->name('recogniser.enhanced-search');
        Route::get('/enhanced-excel-upload', [ProductsRecogniserController::class, 'excelUploadForm'])->name('recogniser.enhanced-excel-upload');
        Route::get('/enhanced-results', [ProductsRecogniserController::class, 'index'])->name('recogniser.enhanced-results');
        Route::get('/download', [ProductsRecogniserController::class, 'index'])->name('recogniser.download');
    });
    
    // Audit Logs
    Route::prefix('audit-logs')->group(function() {
        Route::get('/', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/show/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');
        Route::get('/dashboard', [AuditLogController::class, 'dashboard'])->name('audit-logs.dashboard');
        Route::get('/statistics', [AuditLogController::class, 'statistics'])->name('audit-logs.statistics');
        Route::post('/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
        Route::get('/approved/index', [TradeMarksController::class, 'approved'])->name('audit-logs.approved');

    });
    
    // Methodes/Status Management
    Route::resource('methodes', MethodesController::class);
    Route::get('methodes/trashed/index', [MethodesController::class, 'trashed'])->name('methodes.trashed');
    Route::post('methodes/{id}/restore', [MethodesController::class, 'restore'])->name('methodes.restore');
    Route::delete('methodes/{id}/force-delete', [MethodesController::class, 'forceDelete'])->name('methodes.forceDelete');
    
    // Outlook Email Sync (CC mailbox → AIPTref → status/procedure updates)
    Route::prefix('email-sync')->group(function () {
        Route::get('/', [TrademarkEmailSyncController::class, 'index'])->name('trademarks.email-sync.index');
        Route::get('/settings', [TrademarkEmailSyncController::class, 'settings'])->name('trademarks.email-sync.settings');
        Route::post('/sync', [TrademarkEmailSyncController::class, 'syncNow'])->name('trademarks.email-sync.sync');
        Route::get('/rules', [TrademarkEmailSyncController::class, 'rulesIndex'])->name('trademarks.email-sync.rules');
        Route::post('/rules', [TrademarkEmailSyncController::class, 'rulesStore'])->name('trademarks.email-sync.rules.store');
        Route::delete('/rules/{id}', [TrademarkEmailSyncController::class, 'rulesDestroy'])->name('trademarks.email-sync.rules.destroy');
        Route::get('/{id}', [TrademarkEmailSyncController::class, 'show'])->name('trademarks.email-sync.show');
        Route::post('/{id}/apply', [TrademarkEmailSyncController::class, 'apply'])->name('trademarks.email-sync.apply');
        Route::post('/{id}/dismiss', [TrademarkEmailSyncController::class, 'dismiss'])->name('trademarks.email-sync.dismiss');
        Route::post('/{id}/reprocess', [TrademarkEmailSyncController::class, 'reprocess'])->name('trademarks.email-sync.reprocess');
    });

    // POA (Power of Attorney) Management
    Route::prefix('poa')->group(function() {
        Route::get('/', [POAController::class, 'index'])->name('poa.index');
        Route::get('/create', [POAController::class, 'create'])->name('poa.create');
        Route::post('/store', [POAController::class, 'store'])->name('poa.store');
        Route::get('/show/{id}', [POAController::class, 'show'])->name('poa.show');
        Route::get('/edit/{id}', [POAController::class, 'edit'])->name('poa.edit');
        Route::put('/update/{id}', [POAController::class, 'update'])->name('poa.update');
        Route::delete('/destroy/{id}', [POAController::class, 'destroy'])->name('poa.destroy');
        
        // Selection and Generation
        Route::get('/select', [POAController::class, 'selectTemplate'])->name('poa.select');
        Route::get('/templates/{countryId}', [POAController::class, 'getTemplatesByCountry'])->name('poa.templates-by-country');
        Route::get('/generate/{id}', [POAController::class, 'generateForm'])->name('poa.generate.form');
        Route::post('/generate/{id}', [POAController::class, 'generate'])->name('poa.generate');
        Route::post('/download-pdf/{id}', [POAController::class, 'downloadPDF'])->name('poa.download.pdf');
        
        // E-Signature Routes
        Route::post('/save-signature/{id}', [POAController::class, 'saveSignature'])->name('poa.save-signature');
        Route::get('/signed/{reference}', [POAController::class, 'viewSignedDocument'])->name('poa.view-signed');
        Route::post('/verify/{reference}', [POAController::class, 'verifySignature'])->name('poa.verify-signature');
        Route::get('/signed-documents/{id}', [POAController::class, 'signedDocuments'])->name('poa.signed-documents');
        Route::get('/download-signed/{reference}', [POAController::class, 'downloadSignedPDF'])->name('poa.download-signed-pdf');
    });
    
});
