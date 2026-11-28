<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccTransactionController;
use App\Http\Controllers\CountriesReportController;
use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\EnhancedProductSearchController;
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

Route::get('/', function () {
    return redirect()->route('login');
    //return view('welcome'); 

});

// Public download routes (no authentication required)
Route::get('/sample-products-csv', function () {
    return response()->download(public_path('sample_products.csv'), 'sample_products.csv');
});

Route::get('/sample-products-excel', function () {
    return response()->download(public_path('real_sample_products.xlsx'), 'sample_products.xlsx');
});

// Logo file list for the SIS image-search sync; reached from outside the office network, so token-protected instead.
Route::get('/trademark-logos', function (Request $request) {
    $token = (string) config('services.sis.token');
    abort_if($token === '' || !hash_equals($token, (string) $request->header('X-Sync-Token')), 403);
    $files = [];
    foreach (new DirectoryIterator(public_path('TradeMarksLogo')) as $file) {
        if ($file->isFile() && preg_match('/\.(jpe?g|png|gif|bmp|webp)$/i', $file->getFilename())) {
            $files[] = $file->getFilename();
        }
    }
    return response()->json($files);
})->withoutMiddleware([\App\Http\Middleware\RestrictAccess::class]);

//Auth::routes();

//Auth routes
Route::group(['middleware' => 'web'], function () {

    Route::view('/login', 'welcome')->middleware('guest')->name('login');

    // GET fallback: bookmarks, redirects, or <a href> to login-action must not 405
    Route::get('/login-action', function () {
        return redirect()->route('login');
    });
    Route::post('/login-action', [App\Http\Controllers\CustomAuthController::class, 'customLogin'])->name('custom.login');
    Route::post('/custom-logout', [App\Http\Controllers\CustomAuthController::class, 'customLogout'])->name('custom.logout');
    //update password
    Route::get('/editPassword', [App\Http\Controllers\CustomAuthController::class, 'editPassword'])->name('custom.editPassword');
    Route::put('/updatePassword', [App\Http\Controllers\CustomAuthController::class, 'updatePassword'])->name('custom.updatePassword');
});
Route::post('/confirm-password', function () {
    return view('auth.passwords.confirm');
})->middleware('auth')->name('password.confirm');


Route::group(['middleware' => ['web', 'auth']], function () {

    Route::get('/my-team', [App\Http\Controllers\UserPersonalPermissionController::class, 'index'])->name('my-team.index');
    Route::get('/my-team/{id}/permissions', [App\Http\Controllers\UserPersonalPermissionController::class, 'show'])
        ->whereNumber('id')
        ->name('my-team.permissions.show');
    Route::put('/my-team/{id}/permissions', [App\Http\Controllers\UserPersonalPermissionController::class, 'update'])
        ->whereNumber('id')
        ->name('my-team.permissions.update');

    Route::group(['prefix' => 'users'], function () {
        Route::get('/index', [App\Http\Controllers\UsersController::class, 'index'])->name('users.index');
        Route::get('/add', [App\Http\Controllers\UsersController::class, 'create'])->name('users.create');
        Route::post('/store', [App\Http\Controllers\UsersController::class, 'store'])->name('users.store');
        Route::get('/show/{id}', [App\Http\Controllers\UsersController::class, 'show'])->name('users.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\UsersController::class, 'destroy'])->name('users.delete');
        Route::get('/active/{id}', [App\Http\Controllers\UsersController::class, 'active'])->name('users.active');
        Route::get('/unactive/{id}', [App\Http\Controllers\UsersController::class, 'unactive'])->name('users.unactive');
        Route::get('/edit/{id}', [App\Http\Controllers\UsersController::class, 'edit'])->name('users.edit');
        Route::put('/update/{id}', [App\Http\Controllers\UsersController::class, 'update'])->name('users.update');

        //mark as read notification
        Route::get('/mark_read/{id}', [App\Http\Controllers\UsersController::class, 'mark_read'])->name('notifications.mark_read');
    });

    // System-wide update announcements + mandatory acknowledgement
    Route::prefix('system-updates')->name('system-updates.')->group(function () {
        Route::get('/', [App\Http\Controllers\SystemUpdateController::class, 'index'])->name('index');
        Route::get('/manage', [App\Http\Controllers\SystemUpdateController::class, 'manage'])->name('manage');
        Route::get('/create', [App\Http\Controllers\SystemUpdateController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\SystemUpdateController::class, 'store'])->name('store');
        Route::get('/{systemUpdate}', [App\Http\Controllers\SystemUpdateController::class, 'show'])->name('show');
        Route::get('/{systemUpdate}/edit', [App\Http\Controllers\SystemUpdateController::class, 'edit'])->name('edit');
        Route::put('/{systemUpdate}', [App\Http\Controllers\SystemUpdateController::class, 'update'])->name('update');
        Route::delete('/{systemUpdate}', [App\Http\Controllers\SystemUpdateController::class, 'destroy'])->name('destroy');
        Route::post('/{systemUpdate}/publish', [App\Http\Controllers\SystemUpdateController::class, 'publish'])->name('publish');
        Route::post('/{systemUpdate}/unpublish', [App\Http\Controllers\SystemUpdateController::class, 'unpublish'])->name('unpublish');
        Route::get('/{systemUpdate}/acknowledgements', [App\Http\Controllers\SystemUpdateController::class, 'acknowledgements'])->name('acknowledgements');
        Route::post('/{systemUpdate}/acknowledge', [App\Http\Controllers\SystemUpdateController::class, 'acknowledge'])->name('acknowledge');
    });

    Route::group(['prefix' => 'departments'], function () {
        Route::get('/index', [App\Http\Controllers\DepartmentsController::class, 'index'])->name('departments.index');
        Route::get('/add', [App\Http\Controllers\DepartmentsController::class, 'create'])->name('departments.create');
        Route::post('/store', [App\Http\Controllers\DepartmentsController::class, 'store'])->name('departments.store');
        Route::get('/show/{id}', [App\Http\Controllers\DepartmentsController::class, 'show'])->name('departments.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\DepartmentsController::class, 'destroy'])->name('departments.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\DepartmentsController::class, 'edit'])->name('departments.edit');
        Route::put('/update/{id}', [App\Http\Controllers\DepartmentsController::class, 'update'])->name('departments.update');
    });

    Route::group(['prefix' => 'clients'], function () {
        Route::get('/index', [App\Http\Controllers\ClientsController::class, 'index'])->name('clients.index');
        Route::get('/add', [App\Http\Controllers\ClientsController::class, 'create'])->name('clients.create');
        Route::post('/store', [App\Http\Controllers\ClientsController::class, 'store'])->name('clients.store');
        Route::get('/show/{id}', [App\Http\Controllers\ClientsController::class, 'show'])->name('clients.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\ClientsController::class, 'destroy'])->name('clients.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\ClientsController::class, 'edit'])->name('clients.edit');
        Route::put('/update/{id}', [App\Http\Controllers\ClientsController::class, 'update'])->name('clients.update');

        Route::get('/sendtoclient/{id}', [App\Http\Controllers\ClientsController::class, 'sendtoclient'])->name('clients.sendtoclient');
        Route::post('/sendtoclientaction', [App\Http\Controllers\ClientsController::class, 'sendtoclientaction'])->name('clients.sendtoclientaction');
        Route::get('/sendtoclientprint', [App\Http\Controllers\ClientsController::class, 'sendtoclientprint'])->name('clients.sendtoclientprint');
        Route::get('/export-pdf', [App\Http\Controllers\ClientsController::class, 'exportPdf'])->name('clients.exportPdf');

        // Client consolidation routes
        Route::get('/consolidate', [App\Http\Controllers\ClientsController::class, 'showConsolidationForm'])->name('clients.consolidate');

        Route::post('/consolidate', [App\Http\Controllers\ClientsController::class, 'consolidateClients'])->name('clients.consolidate.store');

        // Soft delete routes
        Route::get('/trashed', [App\Http\Controllers\ClientsController::class, 'trashed'])->name('clients.trashed');
        Route::patch('/restore/{id}', [App\Http\Controllers\ClientsController::class, 'restore'])->name('clients.restore');
        Route::delete('/force-delete/{id}', [App\Http\Controllers\ClientsController::class, 'forceDelete'])->name('clients.force-delete');

        Route::get('/professional-report/{id}', [App\Http\Controllers\ClientsController::class, 'generateProfessionalReport'])->name('clients.professional-report');
        Route::get('/statistics', [App\Http\Controllers\ClientsController::class, 'statistics'])->name('clients.statistics');

        // Country Analysis Routes
        Route::get('/country-analysis', [App\Http\Controllers\ClientsController::class, 'countryAnalysis'])->name('clients.country-analysis');
        Route::get('/country-analysis-data', [App\Http\Controllers\ClientsController::class, 'countryAnalysisData'])->name('clients.country-analysis-data');
    });

    Route::group(['prefix' => 'methodes'], function () {
        Route::get('/index', [App\Http\Controllers\MethodesController::class, 'index'])->name('methodes.index');
        Route::get('/add', [App\Http\Controllers\MethodesController::class, 'create'])->name('methodes.create');
        Route::post('/store', [App\Http\Controllers\MethodesController::class, 'store'])->name('methodes.store');
        Route::get('/show/{id}', [App\Http\Controllers\MethodesController::class, 'show'])->name('methodes.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\MethodesController::class, 'destroy'])->name('methodes.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\MethodesController::class, 'edit'])->name('methodes.edit');
        Route::put('/update/{id}', [App\Http\Controllers\MethodesController::class, 'update'])->name('methodes.update');
    });

    Route::group(['prefix' => 'procedures'], function () {
        Route::get('/index', [App\Http\Controllers\ProceduresController::class, 'index'])->name('procedures.index');
        Route::get('/add',   [App\Http\Controllers\ProceduresController::class, 'create'])->name('procedures.create');
        Route::post('/store', [App\Http\Controllers\ProceduresController::class, 'store'])->name('procedures.store');
        Route::get('/show/{id}', [App\Http\Controllers\ProceduresController::class, 'show'])->name('procedures.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\ProceduresController::class, 'destroy'])->name('procedures.delete');
        Route::get('/edit/{id}',         [App\Http\Controllers\ProceduresController::class, 'edit'])->name('procedures.edit');
        Route::put('/update/{id}',   [App\Http\Controllers\ProceduresController::class, 'update'])->name('procedures.update');
    });

    Route::group(['prefix' => 'associates'], function () {
        Route::get('/index', [App\Http\Controllers\AssociatesController::class, 'index'])->name('associates.index');
        Route::get('/add', [App\Http\Controllers\AssociatesController::class, 'create'])->name('associates.create');
        Route::post('/store', [App\Http\Controllers\AssociatesController::class, 'store'])->name('associates.store');
        Route::get('/show/{id}', [App\Http\Controllers\AssociatesController::class, 'show'])->name('associates.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\AssociatesController::class, 'destroy'])->name('associates.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\AssociatesController::class, 'edit'])->name('associates.edit');
        Route::put('/update/{id}', [App\Http\Controllers\AssociatesController::class, 'update'])->name('associates.update');

        // Associate consolidation routes
        Route::get('/consolidate', [App\Http\Controllers\AssociatesController::class, 'showConsolidationForm'])->name('associates.consolidate');
        Route::post('/consolidate', [App\Http\Controllers\AssociatesController::class, 'consolidateAssociates'])->name('associates.consolidate.store');

        // Soft delete routes
        Route::get('/trashed', [App\Http\Controllers\AssociatesController::class, 'trashed'])->name('associates.trashed');
        Route::patch('/restore/{id}', [App\Http\Controllers\AssociatesController::class, 'restore'])->name('associates.restore');
        Route::delete('/force-delete/{id}', [App\Http\Controllers\AssociatesController::class, 'forceDelete'])->name('associates.force-delete');
    });















    // Enhanced Product Search Routes (V2 - Production-Ready)
    Route::middleware(['auth'])->prefix('recogniser/v2')->name('recogniser.enhanced.')->group(function () {

        // Search Form & Processing
        Route::get('/search', [EnhancedProductSearchController::class, 'searchForm'])
            ->name('search');

        Route::post('/search', [EnhancedProductSearchController::class, 'processSearch'])
            ->name('search.process');

        // Excel Upload & Processing
        Route::get('/excel', [EnhancedProductSearchController::class, 'excelUploadForm'])
            ->name('excel');

        Route::post('/excel/upload', [EnhancedProductSearchController::class, 'uploadExcel'])
            ->name('excel.upload');

        Route::match(['get', 'post'], '/excel/{batchId}/search', [EnhancedProductSearchController::class, 'searchExcelProducts'])
            ->name('excel.search');

        Route::get('/excel/{batchId}/export', [EnhancedProductSearchController::class, 'exportToWord'])
            ->name('excel.export');

        Route::post('/excel/{batchId}/confirm', [EnhancedProductSearchController::class, 'confirmSelections'])
            ->name('excel.confirm');

        // Batch Status (AJAX)
        Route::get('/batch/{batchId}/status', [EnhancedProductSearchController::class, 'getBatchStatus'])
            ->name('batch.status');

        // Selection History
        Route::get('/history', [EnhancedProductSearchController::class, 'getSelectionHistory'])
            ->name('history');

        // Country Autocomplete (AJAX)
        Route::get('/countries/search', [EnhancedProductSearchController::class, 'searchCountries'])
            ->name('countries.search');
    });










    //chatgpt routes
    Route::group(['prefix' => 'chatgpt'], function () {
        Route::get('/', [App\Http\Controllers\ChatGPTController::class, 'index'])->name('chatgpt.index');
        Route::post('/ask', [App\Http\Controllers\ChatGPTController::class, 'ask'])->name('chatgpt.ask');
    });

    //notification routes
    // Route::get('/notification', [App\Http\Controllers\HomeUsersController::class, 'notification']);

    //import EXCEL routes
    Route::get('/file-import', [App\Http\Controllers\ExcelImportController::class, 'importView'])->name('import-view');
    Route::post('/import', [App\Http\Controllers\ExcelImportController::class, 'tests'])->name('import');

    //deleting TMs
    Route::get('/file-delete', [App\Http\Controllers\ExcelImportController::class, 'deleteView'])->name('delete-view');
    Route::post('/delete', [App\Http\Controllers\ExcelImportController::class, 'delete'])->name('delete');

    // image process 
    Route::get('/file-proccess', [App\Http\Controllers\ExcelImportController::class, 'proccessView'])->name('proccess-view');
    Route::post('/proccess', [App\Http\Controllers\ExcelImportController::class, 'proccess'])->name('proccess');

    // calsses seeding
    Route::get('/file-calsses', [App\Http\Controllers\ExcelImportController::class, 'calssesView'])->name('calsses-seeding');
    Route::post('/seedingproccess', [App\Http\Controllers\ExcelImportController::class, 'seedingproccess'])->name('seedingproccess');

    // Module Management Routes (Admin Only)
    Route::group(['prefix' => 'modules', 'middleware' => 'auth'], function () {
        Route::get('/', [App\Http\Controllers\ModuleController::class, 'index'])->name('modules.index');
        Route::post('/{module}/toggle', [App\Http\Controllers\ModuleController::class, 'toggle'])->name('modules.toggle');
        Route::post('/{module}/enable', [App\Http\Controllers\ModuleController::class, 'enable'])->name('modules.enable');
        Route::post('/{module}/disable', [App\Http\Controllers\ModuleController::class, 'disable'])->name('modules.disable');
        Route::get('/{module}/status', [App\Http\Controllers\ModuleController::class, 'status'])->name('modules.status');
        Route::post('/enable-all', [App\Http\Controllers\ModuleController::class, 'enableAll'])->name('modules.enableAll');
        Route::post('/disable-all', [App\Http\Controllers\ModuleController::class, 'disableAll'])->name('modules.disableAll');
    });

    // Access Control IP rules (Admin only - checked in controller)
    Route::group(['prefix' => 'access-control/ips', 'middleware' => 'auth'], function () {
        Route::get('/', [App\Http\Controllers\AccessControlAllowedIpController::class, 'index'])->name('access-control.ips.index');
        Route::post('/', [App\Http\Controllers\AccessControlAllowedIpController::class, 'store'])->name('access-control.ips.store');
        Route::delete('/{id}', [App\Http\Controllers\AccessControlAllowedIpController::class, 'destroy'])->name('access-control.ips.destroy');
    });

    //trademarks crud - MOVED TO TRADEMARKS MODULE
    // All trademark routes are now in: Modules/TradeMarks/Routes/web.php
    // Access via: /trademarks/trademarkstkts/*
    // Old routes commented out to force use of module routes

    /*
        Route::group(['prefix' => 'trademarkstkts'], function() {
        Route::get('/',[App\Http\Controllers\TradeMarksController::class,'index'])->name('trademarkstkts.index');
        Route::get('/renewals',[App\Http\Controllers\TradeMarksController::class,'renewals'])->name('trademarkstkts.renewals');
        Route::post('/renewals/mark-done/{id}',[App\Http\Controllers\TradeMarksController::class,'markRenewalDone'])->name('trademarkstkts.renewals.markDone');
        Route::get('download',[App\Http\Controllers\TradeMarksController::class,'download'])->name('trademarkstkts.download');
        Route::get('/tkt_questions',[App\Http\Controllers\TradeMarksController::class,'tkt_questions'])->name('tkt_questions');
        Route::get('/add', [App\Http\Controllers\TradeMarksController::class, 'create'])->name('trademarkstkts.create');
        Route::post('/store', [App\Http\Controllers\TradeMarksController::class, 'store'])->name('trademarkstkts.store');
        Route::get('/show/{id}', [App\Http\Controllers\TradeMarksController::class, 'show'])->name('trademarkstkts.show');
        Route::get('/audit-logs/{id}', [App\Http\Controllers\TradeMarksController::class, 'getAuditLogs'])->name('trademarkstkts.audit-logs');
        Route::patch('/update/{id}', [App\Http\Controllers\TradeMarksController::class, 'update'])->name('trademarkstkts.update');
        Route::delete('/destroy/{id}', [App\Http\Controllers\TradeMarksController::class, 'destroy'])->name('trademarkstkts.destroy');
        Route::post('/fileUploadPost', [App\Http\Controllers\TradeMarksController::class, 'fileUploadPost'])->name('fileUploadPost');
        Route::get('/report', [App\Http\Controllers\TradeMarksController::class, 'report'])->name('trademarkstkts.report');
        Route::post('/excel', [App\Http\Controllers\TradeMarksController::class, 'excel'])->name('trademarkstkts.excel');
         Route::post('/pdf', [App\Http\Controllers\TradeMarksController::class, 'pdf'])->name('trademarkstkts.pdf');
        Route::get('/request_report', [App\Http\Controllers\TradeMarksController::class, 'request_report'])->name('trademarkstkts.request_report');
        
        // Client Trademark Export Routes
        Route::get('/client-export-form', [App\Http\Controllers\TradeMarksController::class, 'clientExportForm'])->name('trademarkstkts.client-export-form');
        Route::post('/client-export-preview', [App\Http\Controllers\TradeMarksController::class, 'clientExportPreview'])->name('trademarkstkts.client-export-preview');
        Route::post('/export-client', [App\Http\Controllers\TradeMarksController::class, 'exportClientTrademarks'])->name('trademarkstkts.export-client');     
        // add request 
        Route::get('/add-request/{id}', [App\Http\Controllers\TradeMarksController::class, 'addRequest'])->name('trademarkstkts.add_request'); 
        //        scanner sync
        Route::get('/trademarkstktspython', [App\Http\Controllers\TradeMarksController::class, 'trademarkstktspython'])->name('trademarkstkts.trademarkstktspython');
        //    Route::view('/create', 'tickets.add')->name('trademarkstkts.create');
        //   Route::get('/create',[App\Http\Controllers\TKTsController::class,'tkt_questions'])->name('trademarkstkts.create');
       // Route::get('/brachedtrademarkstkts', [App\Http\Controllers\TradeMarksController::class, 'brachedtrademarkstkts'])->name('trademarkstkts.brachedtrademarkstkts');
        
        Route::get('/brachedtrademarkstkts_view', [App\Http\Controllers\TradeMarksController::class, 'brachedtrademarkstkts_view'])->name('trademarkstkts.brachedtrademarkstkts_view');
        Route::get('/brachedtrademarkstkts', [App\Http\Controllers\TradeMarksController::class, 'brachedtrademarkstkts'])->name('trademarkstkts.brachedtrademarkstkts');
       
       
        Route::get('/passed-deadline-trademarkstkts/{id}', [App\Http\Controllers\TradeMarksController::class, 'passeddeadlinetrademarkstkts'])->name('trademarkstkts.passeddeadlinetrademarkstkts');

        Route::get('/folders/{id}', [App\Http\Controllers\TradeMarksController::class, 'folders'])->name('trademarkstkts.folders');
        
        Route::get('/empty', [App\Http\Controllers\TradeMarksController::class, 'empty'])->name('trademarkstkts.empty');

        Route::get('/pdf-download', [App\Http\Controllers\TradeMarksController::class, 'pdf'])->name('trademarks.pdf.download');

        });
        
        Route::get('/fetch-currencies', [App\Http\Controllers\TradeMarksController::class, 'fetchCurrencies']);
        */

    // Redirect old trademark routes to module
    Route::redirect('/trademarkstkts', '/trademarks/trademarkstkts', 301)->middleware('permission:trademark-list');
    Route::redirect('/trademarkstkts/{any}', '/trademarks/trademarkstkts/{any}', 301)->where('any', '.*')->middleware('permission:trademark-list');


    // flow approve
    Route::get('actions-type-transactions/user-assignments/{user}', [App\Http\Controllers\ActionsTypeTransactionController::class, 'userAssignments'])
        ->name('actions-type-transactions.user-assignments');
    Route::post('actions-type-transactions/user-assignments/{user}', [App\Http\Controllers\ActionsTypeTransactionController::class, 'syncUserAssignments'])
        ->name('actions-type-transactions.sync-user-assignments');
     Route::post('actions-type-transactions/add-workflow-role', [App\Http\Controllers\ActionsTypeTransactionController::class, 'addWorkflowRole'])
        ->name('actions-type-transactions.add-workflow-role');
    Route::resource('actions-type-transactions', App\Http\Controllers\ActionsTypeTransactionController::class);

    // Fetch currencies route (used by transaction forms)
    Route::get('/fetch-currencies', [AccTransactionController::class, 'fetchCurrencies'])->name('fetch-currencies');

    Route::prefix('acc-transactions')->group(function () {
        Route::get('/index/{table}/{id}', [AccTransactionController::class, 'index'])->name('acc-transactions.index');
        Route::get('/create/{id}', [AccTransactionController::class, 'create'])->name('acc-transactions.create');
        Route::post('/{id}/{id_type}', [AccTransactionController::class, 'store'])->name('acc-transactions.store');
        Route::get('/edit/{id}', [AccTransactionController::class, 'edit'])->name('acc-transactions.edit');
        Route::put('/update/{id}', [AccTransactionController::class, 'update'])->name('acc-transactions.update');
        // Route::get('/my-transactions', [AccTransactionController::class, 'MyTransactions'])->name('acc-transactions.MyTransactions');
        Route::get('/my-acc-transactions', [AccTransactionController::class, 'MyTransactions'])->name('acc-transactions.MyTransactions');
        Route::get('/my-acc-transactions-ajax', [AccTransactionController::class, 'MyTransactionsAjax'])->name('acc-transactions.MyTransactionsAjax');

        //Route::get('/acc-transactions', [AccTransactionController::class, 'Transactions'])->name('acc-transactions.Transactions');
        //Route::get('/acc-transactions-ajax', [AccTransactionController::class, 'TransactionsAjax'])->name('acc-transactions.TransactionsAjax');

        Route::get('/related-to-transactions/{table}/{id}', [AccTransactionController::class, 'RelatedToTransAction'])->name('acc-transactions.RelatedToTransAction');

        Route::get('/fetch-by-refno', [AccTransactionController::class, 'fetch'])
            ->name('acc-transactions.fetchByRefNo');

        Route::post('/make-billed', [AccTransactionController::class, 'makeBilled'])
            ->name('acc-transactions.makeBilled');

        Route::get('/route-index-access', [AccTransactionController::class, 'routeindexaccess'])
            ->name('acc-transactions.routeindexaccess');

        Route::post('/toggle-has-bill', [AccTransactionController::class, 'toggleHasBill'])
            ->name('acc-transactions.toggleHasBill');

        // Delete transaction route
        Route::delete('/{id}', [AccTransactionController::class, 'destroy'])
            ->name('acc-transactions.destroy');

        // Role-based approval routes
        Route::get('/dashboard', [AccTransactionController::class, 'getRoleDashboard'])
            ->name('acc-transactions.dashboard');

        Route::get('/pending-for-role', [AccTransactionController::class, 'getPendingTransactionsForRole'])
            ->name('acc-transactions.pending-for-role');

        Route::match(['post', 'patch'], '/pending-field/{id}', [AccTransactionController::class, 'patchPendingField'])
            ->name('acc-transactions.pending-field');

        Route::match(['post', 'patch'], '/pending-currency/{id}', [AccTransactionController::class, 'patchPendingCurrency'])
            ->name('acc-transactions.pending-currency');

        Route::get('/waiting', [AccTransactionController::class, 'getWaitingTransactions'])
            ->name('acc-transactions.waiting');
 
        // Test route for debugging
        Route::get('/test-has-bills/{id}', function ($id) {
            $transaction = \App\Models\AccTransaction::find($id);
            if ($transaction) {
                return response()->json([
                    'id' => $transaction->id,
                    'has_bills' => $transaction->has_bills,
                    'aiptref' => $transaction->aiptref
                ]);
            }
            return response()->json(['error' => 'Transaction not found'], 404);
        })->middleware('permission:transaction-view');

        //  Route::get('/reports', [AccTransactionController::class, 'Transactions'])->name('acc-transactions.reports');
        //Route::get('/transactions/reports', [TransactionController::class, 'reports'])->name('transactions.reports');
        //  Route::get('/report/summary', [AccTransactionController::class, 'reportSummary'])->name('acc-transactions.reports');
        //  Route::get('/report/data', [AccTransactionController::class, 'reportData'])->name('acc-transactions.reports');

    });

    Route::get('/transactionsreport/TM', [AccTransactionController::class, 'indexReportTm'])->name('transactions.report.Tm.index');
    // Route::get('/transactionsreport', [AccTransactionController::class, 'indexReport'])->name('transactions.report.index');
    Route::get('/transactionsreport/TM', [AccTransactionController::class, 'indexReportTm'])->name('transactions.report.Tm.index');
    Route::get('/transactionsreport/LI', [AccTransactionController::class, 'indexReportLi'])->name('transactions.report.Li.index');

    // Route::post('/transactionsreport/generate', [AccTransactionController::class, 'generateReport'])->name('transactions.report.generate');
    Route::post('/transactionsreport/generateTM', [AccTransactionController::class, 'generateTmReport'])->name('transactions.report.generateTm');
    Route::post('/transactionsreport/generateLI', [AccTransactionController::class, 'generateLiReport'])->name('transactions.report.generateLi');
    Route::post('/transactionsreport/export', [AccTransactionController::class, 'exportReport'])->name('transactions.report.export');
    Route::post('/transactionsreport/tm/exportex', [AccTransactionController::class, 'exportexReport'])->name('transactions.report.tm.exportex');
    Route::post('/transactionsreport/li/exportex', [AccTransactionController::class, 'exportliexReport'])->name('transactions.report.li.exportex');
    Route::get('/transactionsreport/tm/columns/template', [AccTransactionController::class, 'tmColumnsTemplate'])->name('transactions.report.tm.columns.template');
        Route::get('/transactionsreport/tm/columns/import', [AccTransactionController::class, 'tmColumnsImport'])->name('transactions.report.tm.columns.import');

    Route::get('/transactionsreport/details/{id}', [AccTransactionController::class, 'getTransactionDetails'])->name('transactions.details');


    // TEST ROUTE: Arabic Excel export test
    Route::get('/test-arabic-excel', [AccTransactionController::class, 'testArabicExcel'])->name('test.arabic.excel');

    //ajax
    Route::get('/transactionsreport/get-related-records', function (Request $request) {
        try {
            $controller = new AccTransactionController();
            $table = $request->input('table');

            // Debug logging
            \Log::info('getRelatedRecords called', ['table' => $table]);

            $records = $controller->getRelatedRecordsByType($table);

            \Log::info('getRelatedRecords result', ['count' => $records->count()]);

            return response()->json($records);
        } catch (\Exception $e) {
            \Log::error('getRelatedRecords error', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    })->name('transactions.getRelatedRecords')->middleware('permission:transaction-report');




    //Litigation

    Route::group(['prefix' => 'litigation'], function () {
        Route::get('/tkt_questions', [App\Http\Controllers\LitigationController::class, 'tkt_questions'])->name('litigation.tkt_questions');
        Route::get('/add', [App\Http\Controllers\LitigationController::class, 'create'])->name('litigation.create');
        Route::post('/store', [App\Http\Controllers\LitigationController::class, 'store'])->name('litigation.store');
        Route::get('/show/{id}', [App\Http\Controllers\LitigationController::class, 'show'])->name('litigation.show');
        Route::patch('/update/{id}', [App\Http\Controllers\LitigationController::class, 'update'])->name('litigation.update');
        Route::post('/fileUploadPost', [App\Http\Controllers\LitigationController::class, 'fileUploadPost'])->name('litigation.fileUploadPost');
        Route::get('/report', [App\Http\Controllers\LitigationController::class, 'report'])->name('litigation.report');
        Route::post('/excel', [App\Http\Controllers\LitigationController::class, 'excel'])->name('litigation.excel');
        Route::get('/request_report', [App\Http\Controllers\LitigationController::class, 'request_report'])->name('litigation.request_report');
    });

    //notification

    Route::group(['prefix' => 'notifications'], function () {
        Route::get('/unread-count', [App\Http\Controllers\UsersController::class, 'unreadNotificationsCount'])->name('notifications.unread-count');
        Route::get('/index', [App\Http\Controllers\NotificationController::class, 'viewnotification'])->name('notifications.index');
        Route::get('/add/{id}', [App\Http\Controllers\NotificationController::class, 'create'])->name('notifications.create');
        Route::post('/store', [App\Http\Controllers\NotificationController::class, 'store'])->name('notifications.store');
        Route::get('/show/{id}', [App\Http\Controllers\NotificationController::class, 'show'])->name('notifications.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\NotificationController::class, 'edit'])->name('notifications.edit');
        Route::put('/update/{id}', [App\Http\Controllers\NotificationController::class, 'update'])->name('notifications.update');
        Route::get('/notificationall', [App\Http\Controllers\NotificationController::class, 'notificationall'])->name('notifications.notificationall');

        Route::get('/addnotificationtotrademark/{id}', [App\Http\Controllers\NotificationController::class, 'addnotificationtotrademark'])->name('notifications.addnotificationtotrademark');
        Route::get('/showrelatedNotification/{id}', [App\Http\Controllers\NotificationController::class, 'relatedNotification'])->name('notifications.relatedNotification');
    });

    Route::group(['prefix' => 'roles'], function () {
        Route::get('/index', [App\Http\Controllers\RoleController::class, 'index'])->name('roles.index');
        Route::get('/add', [App\Http\Controllers\RoleController::class, 'create'])->name('roles.create');
        Route::post('/store', [App\Http\Controllers\RoleController::class, 'store'])->name('roles.store');
        Route::get('/show/{id}', [App\Http\Controllers\RoleController::class, 'show'])->name('roles.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\RoleController::class, 'destroy'])->name('roles.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/update/{id}', [App\Http\Controllers\RoleController::class, 'update'])->name('roles.update');
    });

    Route::group(['prefix' => 'permissions'], function () {
        Route::get('/index', [App\Http\Controllers\PermissionController::class, 'index'])->name('permissions.index');
        Route::get('/add', [App\Http\Controllers\PermissionController::class, 'create'])->name('permissions.create');
        Route::post('/store', [App\Http\Controllers\PermissionController::class, 'store'])->name('permissions.store');
        Route::get('/show/{id}', [App\Http\Controllers\PermissionController::class, 'show'])->name('permissions.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\PermissionController::class, 'destroy'])->name('permissions.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\PermissionController::class, 'edit'])->name('permissions.edit');
        Route::put('/update/{id}', [App\Http\Controllers\PermissionController::class, 'update'])->name('permissions.update');
    });


    Route::group(['prefix' => 'notifications'], function () {
        Route::get('/extend', [App\Http\Controllers\NotificationController::class, 'extend'])->name('notifications.extend');
        Route::get('/markasread/{id}', [App\Http\Controllers\NotificationController::class, 'markasread'])->name('notifications.markasread');
    });

    // In-app notifications (Laravel notifications table)
    Route::group(['prefix' => 'app-notifications'], function () {
        Route::get('/', [App\Http\Controllers\AppNotificationController::class, 'index'])->name('app-notifications.index');
        Route::get('/go/{id}', [App\Http\Controllers\AppNotificationController::class, 'go'])->name('app-notifications.go');
        Route::post('/read-all', [App\Http\Controllers\AppNotificationController::class, 'markAllRead'])->name('app-notifications.read-all');
        Route::get('/stream', [App\Http\Controllers\AppNotificationController::class, 'stream'])->name('app-notifications.stream');
    });

    Route::post('notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');

    Route::group(['prefix' => 'requirments'], function () {
        Route::get('/index', [App\Http\Controllers\RequirmentsController::class, 'index'])->name('requirments.index');
        Route::get('/add', [App\Http\Controllers\RequirmentsController::class, 'create'])->name('requirments.create');
        Route::post('/store', [App\Http\Controllers\RequirmentsController::class, 'store'])->name('requirments.store');
        Route::get('/show/{id}', [App\Http\Controllers\RequirmentsController::class, 'show'])->name('requirments.show');
        Route::delete('/delete/{id}', [App\Http\Controllers\RequirmentsController::class, 'destroy'])->name('requirments.delete');
        Route::get('/edit/{id}', [App\Http\Controllers\RequirmentsController::class, 'edit'])->name('requirments.edit');
        Route::post('/upload-image', [App\Http\Controllers\RequirmentsController::class, 'uploadImage'])->name('requirments.upload-image');
        Route::put('/update/{id}', [App\Http\Controllers\RequirmentsController::class, 'update'])->name('requirments.update');
        //select a requirment
        Route::get('/select', [App\Http\Controllers\RequirmentsController::class, 'select'])->name('requirments.select');
        Route::get('/result', [App\Http\Controllers\RequirmentsController::class, 'result'])->name('requirments.result');
    });

    Route::group(['prefix' => 'recogniser'], function () {
        // Product Recogniser - Main Routes
        Route::get('/', [App\Http\Controllers\ProductsRecogniserController::class, 'index'])->name('recogniser.dashboard');

        // Excel Upload Search
        Route::get('/excel', [App\Http\Controllers\ProductsRecogniserController::class, 'excelUploadForm'])->name('recogniser.excel.form');
        Route::post('/excel/process', [App\Http\Controllers\ProductsRecogniserController::class, 'processExcelSearch'])->name('recogniser.excel.process');

        // Single Word Search
        Route::get('/word', [App\Http\Controllers\ProductsRecogniserController::class, 'wordSearchForm'])->name('recogniser.word.form');
        Route::post('/word/process', [App\Http\Controllers\ProductsRecogniserController::class, 'processWordSearch'])->name('recogniser.word.process');

        // API Endpoints
        Route::post('/api/search', [App\Http\Controllers\ProductsRecogniserController::class, 'apiWordSearch'])->name('recogniser.api.search');
        Route::get('/api/statistics', [App\Http\Controllers\ProductsRecogniserController::class, 'getStatistics'])->name('recogniser.api.statistics');
        Route::get('/api/debug', [App\Http\Controllers\ProductsRecogniserController::class, 'debugSearch'])->name('recogniser.api.debug');

        // Excel Generator
        Route::get('/download-sample', [App\Http\Controllers\ExcelGeneratorController::class, 'downloadSampleExcel'])->name('recogniser.download.sample');
        Route::get('/download-page', function () {
            return view('recogniser.download');
        })->name('recogniser.download.page')->middleware('permission:recogniser-use');

        // Legacy Routes (for backward compatibility)
        Route::get('/importView', [App\Http\Controllers\ProductsRecogniserController::class, 'importView'])->name('recogniser.importView');
        Route::post('/import', [App\Http\Controllers\ProductsRecogniserController::class, 'import'])->name('recogniser.import');
    });

    Route::get('/view-pdf', [App\Http\Controllers\POAController::class, 'index']);

    Route::post('/generate-pdf', [App\Http\Controllers\POAController::class, 'generatePdf'])->name('generatePdf');

    Route::get('/clear', function () {
        Artisan::call('optimize:clear');
        return redirect()->back();
    })->name('clear')->middleware('permission:system-cache-clear');

    // Countries Report Routes
    Route::get('/countries/report', [CountriesReportController::class, 'index'])->name('countries.report');
    Route::get('/countries/export', [CountriesReportController::class, 'export'])->name('countries.export');
    Route::get('/countries/data', [CountriesReportController::class, 'getData'])->name('countries.data');

    // Applicant CRUD moved to TradeMarks module: /trademarks/applicants (trademarks.applicants.*)

    // Test route to debug
    Route::get('/test-route', function () {
        return 'Test route is working!';
    })->name('test.route')->middleware('permission:system-cache-clear');
});


//telescope 
Route::middleware(['telescope'])->group(function () {
    // Telescope::routes();
});

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::post('/home/mark-deadline-done', [App\Http\Controllers\HomeController::class, 'markDeadlineDone'])->name('home.markDeadlineDone');

Route::get('/draft', [App\Http\Controllers\HomeController::class, 'draft']);


//notification feature
Route::view('push-notification', 'PushNotification.Index');
// Route::post('save-push-notification-sub', [PushNotificationController::class, 'saveSubscription']);
// Route::post('send-push-notification', [PushNotificationController::class, 'sendNotification']);

// Nice Classification Routes
Route::prefix('nice-classification')->name('nice-classification.')->group(function () {
    Route::get('/', [App\Http\Controllers\NiceClassificationController::class, 'index'])->name('index');
    Route::get('/class/{classNumber}', [App\Http\Controllers\NiceClassificationController::class, 'show'])->name('show');
    Route::get('/search', [App\Http\Controllers\NiceClassificationController::class, 'search'])->name('search');

    // Bulk Search Routes
    Route::post('/bulk-search', [App\Http\Controllers\NiceClassificationController::class, 'bulkSearch'])->name('bulk-search');
    Route::get('/download-template', [App\Http\Controllers\NiceClassificationController::class, 'downloadTemplate'])->name('download-template');

    // API Routes
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/all', [App\Http\Controllers\NiceClassificationController::class, 'apiGetAll'])->name('all');
        Route::get('/class/{classNumber}', [App\Http\Controllers\NiceClassificationController::class, 'apiGetClass'])->name('class');
        Route::get('/search', [App\Http\Controllers\NiceClassificationController::class, 'apiSearch'])->name('search');
        Route::post('/suggest', [App\Http\Controllers\NiceClassificationController::class, 'apiSuggest'])->name('suggest');
    });
});
