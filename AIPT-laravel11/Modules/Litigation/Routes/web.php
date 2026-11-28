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
    Route::group(['middleware' => ['web','auth']], function () {
        Route::prefix('litigation')->group(function() {
        Route::get('/', 'LitigationController@index')->name('litigation');  


      
            Route::group(['prefix' => 'associates'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'index'])->name('litigation.associates.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'trashed'])->name('litigation.associates.trashed');
                Route::get('/add', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'create'])->name('litigation.associates.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'store'])->name('litigation.associates.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'show'])->name('litigation.associates.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'destroy'])->name('litigation.associates.delete');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'restore'])->name('litigation.associates.restore');
                Route::delete('/force-delete/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'forceDestroy'])->name('litigation.associates.force-delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'edit'])->name('litigation.associates.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'update'])->name('litigation.associates.update'); 
            });

            Route::group(['prefix' => 'clients'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\ClientsController::class, 'index'])->name('litigation.clients.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\ClientsController::class, 'trashed'])->name('litigation.clients.trashed');
                Route::get('/add', [Modules\Litigation\Http\Controllers\ClientsController::class, 'create'])->name('litigation.clients.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\ClientsController::class, 'store'])->name('litigation.clients.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'show'])->name('litigation.clients.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'destroy'])->name('litigation.clients.delete');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'restore'])->name('litigation.clients.restore');
                Route::delete('/force-delete/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'forceDestroy'])->name('litigation.clients.force-delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'edit'])->name('litigation.clients.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\ClientsController::class, 'update'])->name('litigation.clients.update'); 
            });

            Route::group(['prefix' => 'associates'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'index'])->name('litigation.associates.index');
                Route::get('/add', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'create'])->name('litigation.associates.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'store'])->name('litigation.associates.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'show'])->name('litigation.associates.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'destroy'])->name('litigation.associates.delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'edit'])->name('litigation.associates.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\AssociatesController::class, 'update'])->name('litigation.associates.update'); 
            });

            

            Route::group(['prefix' => 'methodes'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\MethodeController::class, 'index'])->name('litigation.methodes.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\MethodeController::class, 'trashed'])->name('litigation.methodes.trashed');
                Route::get('/add', [Modules\Litigation\Http\Controllers\MethodeController::class, 'create'])->name('litigation.methodes.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\MethodeController::class, 'store'])->name('litigation.methodes.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'show'])->name('litigation.methodes.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'destroy'])->name('litigation.methodes.delete');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'restore'])->name('litigation.methodes.restore');
                Route::delete('/force-delete/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'forceDestroy'])->name('litigation.methodes.force-delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'edit'])->name('litigation.methodes.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\MethodeController::class, 'update'])->name('litigation.methodes.update'); 
            });
        
            Route::group(['prefix' => 'procedures'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'index'])->name('litigation.procedures.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'trashed'])->name('litigation.procedures.trashed');
                Route::get('/add', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'create'])->name('litigation.procedures.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'store'])->name('litigation.procedures.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'show'])->name('litigation.procedures.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'destroy'])->name('litigation.procedures.delete');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'restore'])->name('litigation.procedures.restore');
                Route::delete('/force-delete/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'forceDestroy'])->name('litigation.procedures.force-delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'edit'])->name('litigation.procedures.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\ProceduresController::class, 'update'])->name('litigation.procedures.update');
            });

            Route::group(['prefix' => 'requirments'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'index'])->name('litigation.requirments.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'trashed'])->name('litigation.requirments.trashed');
                Route::get('/add', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'create'])->name('litigation.requirments.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'store'])->name('litigation.requirments.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'show'])->name('litigation.requirments.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'destroy'])->name('litigation.requirments.delete');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'restore'])->name('litigation.requirments.restore');
                Route::delete('/force-delete/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'forceDestroy'])->name('litigation.requirments.force-delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'edit'])->name('litigation.requirments.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'update'])->name('litigation.requirments.update'); 
                Route::post('/approve/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'approve'])->name('litigation.requirments.approve');
                Route::post('/disapprove/{id}', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'disapprove'])->name('litigation.requirments.disapprove');
                //select a requirment
                Route::get('/select', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'select'])->name('litigation.requirments.select');
                Route::get('/result', [Modules\Litigation\Http\Controllers\RequirmentsController::class, 'result'])->name('litigation.requirments.result');
            });
      
            Route::group(['prefix' => 'cases'], function() {
                Route::get('/index', [Modules\Litigation\Http\Controllers\CasesController::class, 'index'])->name('litigation.cases.index');
                Route::get('/add', [Modules\Litigation\Http\Controllers\CasesController::class, 'create'])->name('litigation.cases.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\CasesController::class, 'store'])->name('litigation.cases.store')
                    ->middleware('image.uploads:trademark_logo,trademark_new_opponent_logo');
                Route::post('/create-trademark', [Modules\Litigation\Http\Controllers\CasesController::class, 'createTrademark'])->name('litigation.cases.create-trademark')
                    ->middleware('image.uploads:trademark_logo,new_opponent_logo,new_client_logo');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'show'])->name('litigation.cases.show');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'edit'])->name('litigation.cases.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'update'])->name('litigation.cases.update')
                     ->middleware('image.uploads:img_path');
                //select a cases
                Route::get('/select', [Modules\Litigation\Http\Controllers\ReportsController::class, 'select'])->name('litigation.cases.select');
                Route::get('/reportresult', [Modules\Litigation\Http\Controllers\ReportsController::class, 'result'])->name('litigation.cases.reportresult');
                //
                Route::post('/sync/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'sync'])->name('litigation.cases.sync');
                Route::get('/link-search/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'linkSearch'])->name('litigation.cases.link-search');
                Route::post('/sync-opponent-trademark/{caseId}/{opponentTrademarkId}', [Modules\Litigation\Http\Controllers\CasesController::class, 'syncOpponentTrademarkToCase'])->name('litigation.cases.sync-opponent-trademark');
                Route::get('/result/{id}/{type}', [Modules\Litigation\Http\Controllers\CasesController::class, 'result'])->name('litigation.cases.result');
                Route::get('/audit-logs/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'getAuditLogs'])->name('litigation.cases.audit-logs');
                Route::delete('/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'destroyCase']) ->name('litigation.cases.destroy');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\CasesController::class, 'trashed'])->name('litigation.cases.trashed');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\CasesController::class, 'restore'])->name('litigation.cases.restore');

         
                });

            Route::group(['prefix' => 'notes'], function() {
                 Route::get('/index/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'index'])->name('litigation.notes.index');
                Route::get('/add/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'create'])->name('litigation.notes.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\NotesController::class, 'store'])->name('litigation.notes.store');
                Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'show'])->name('litigation.notes.show');
                Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'destroy'])->name('litigation.notes.delete');
                Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'edit'])->name('litigation.notes.edit');
                Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'update'])->name('litigation.notes.update');
                Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\NotesController::class, 'restore'])->name('litigation.notes.restore');
            });

            Route::group(['prefix' => 'documents'], function() {
                Route::get('/index/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'index'])->name('litigation.documents.index');
               Route::get('/add/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'create'])->name('litigation.documents.create');
               Route::post('/store', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'store'])->name('litigation.documents.store')
                    ->middleware('document.uploads:attach');
               Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'show'])->name('litigation.documents.show');
               Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'destroy'])->name('litigation.documents.delete');
               Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'edit'])->name('litigation.documents.edit');
               Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'update'])->name('litigation.documents.update');
               Route::get('/download/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'download'])->name('litigation.documents.download');
               Route::post('/restore/{id}', [Modules\Litigation\Http\Controllers\DocumentsController::class, 'restore'])->name('litigation.documents.restore');

            });

            Route::group(['prefix' => 'opponent-trademarks'], function () {
                Route::get('/', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'index'])
                    ->name('litigation.opponent-trademarks.index');
                Route::get('/trashed', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'trashed'])
                    ->name('litigation.opponent-trademarks.trashed');
                Route::get('/create', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'create'])
                    ->name('litigation.opponent-trademarks.create');
                Route::post('/store', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'store'])
                    ->name('litigation.opponent-trademarks.store')->middleware(['image.uploads:logo', 'document.uploads:document']);
                Route::get('/trademark-search', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'trademarkSearch'])
                    ->name('litigation.opponent-trademarks.trademark-search');
                Route::get('/{id}', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'show'])
                    ->name('litigation.opponent-trademarks.show');
                Route::get('/{id}/edit', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'edit'])
                    ->name('litigation.opponent-trademarks.edit');
                Route::put('/{id}', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'update'])
                    ->name('litigation.opponent-trademarks.update')->middleware(['image.uploads:logo', 'document.uploads:document']);
                Route::delete('/{id}', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'destroy'])
                    ->name('litigation.opponent-trademarks.delete');
                Route::post('/{id}/restore', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'restore'])
                    ->name('litigation.opponent-trademarks.restore');
                Route::delete('/{id}/force-delete', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'forceDelete'])
                    ->name('litigation.opponent-trademarks.force-delete');
                Route::post('/{id}/histories', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'storeHistory'])
                    ->name('litigation.opponent-trademarks.histories.store')
                    ->middleware('document.uploads:attachment');
            });

            Route::group(['prefix' => 'requests'], function() {
            Route::get('/index', [Modules\Litigation\Http\Controllers\RequestsController::class, 'index'])->name('litigation.requests.index');
            Route::get('/non-respond-index', [Modules\Litigation\Http\Controllers\RequestsController::class, 'nonRespondIndex'])->name('litigation.requests.nonRespondIndex');
            Route::get('/add', [Modules\Litigation\Http\Controllers\RequestsController::class, 'create'])->name('litigation.requests.create');
            Route::post('/store', [Modules\Litigation\Http\Controllers\RequestsController::class, 'store'])->name('litigation.requests.store');
            Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\RequestsController::class, 'show'])->name('litigation.requests.show');
            Route::post('/show/{id}/messages', [Modules\Litigation\Http\Controllers\RequestsController::class, 'storeMessage'])->name('litigation.requests.messages.store');
            Route::post('/show/{id}/link', [Modules\Litigation\Http\Controllers\RequestsController::class, 'linkTicket'])->name('litigation.requests.link.store');
            Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\RequestsController::class, 'edit'])->name('litigation.requests.edit');
            Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\RequestsController::class, 'update'])->name('litigation.requests.update');
            });

            Route::group(['prefix' => 'hearing'], function() {
               Route::get('/index/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'index'])->name('litigation.hearing.index');
               Route::get('/add/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'create'])->name('litigation.hearing.create');
               Route::post('/store', [Modules\Litigation\Http\Controllers\HearingsController::class, 'store'])->name('litigation.hearing.store');
               Route::get('/show/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'show'])->name('litigation.hearing.show');
               Route::delete('/delete/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'destroy'])->name('litigation.hearing.delete');
               Route::get('/edit/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'edit'])->name('litigation.hearing.edit');
               Route::put('/update/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'update'])->name('litigation.hearing.update');
               Route::get('/download/{id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'download'])->name('litigation.hearing.download');
               Route::post('/done/{id}/{case_id}', [Modules\Litigation\Http\Controllers\HearingsController::class, 'done'])->name('litigation.hearing.done');

               //deadlines

               Route::group(['prefix' => 'deadlines'], function() {
                    Route::get('/deadlines-index', [Modules\Litigation\Http\Controllers\HearingsController::class, 'deadlines_index'])->name('litigation.hearing.deadlines.index');
                    Route::get('/deadlines-report-index', [Modules\Litigation\Http\Controllers\HearingsController::class, 'report_deadlines_view'])->name('litigation.hearing.report_deadlines.index');   
                    Route::get('/deadlines-report-result', [Modules\Litigation\Http\Controllers\HearingsController::class, 'result'])->name('litigation.hearing.report_deadlines_result.index');            
         
                
             });

            });

            //access to other department
            Route::group(['prefix' => 'reports'], function() {
            //Statistics Dashboard
            Route::get('/statistics', [Modules\Litigation\Http\Controllers\ReportsController::class, 'statistics'])->name('litigation.reports.statistics');
            
            // TeamWatch: Trademarks Summary
            Route::get('/teamwatch/trademarks/summary', [Modules\Litigation\Http\Controllers\ReportsController::class, 'teamwatchTrademarksSummary'])
                ->middleware('teamwatch.access')
                ->name('litigation.reports.teamwatch.summary');
            //TM
            Route::get('/tm_request_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'tm_request_report'])->name('litigation.reports.tmsearch.request_report');    
            Route::get('/tm_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'tm_report'])->name('litigation.reports.tmsearch.report');
            //pt
            Route::get('/pt_request_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'pt_request_report'])->name('litigation.reports.ptsearch.request_report');    
            Route::get('/pt_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'pt_report'])->name('litigation.reports.ptsearch.report');
            //Next Procedure Reports
            Route::get('/procedure_request_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'procedure_request_report'])->name('litigation.reports.procedure.request_report');    
            Route::get('/procedure_report', [Modules\Litigation\Http\Controllers\ReportsController::class, 'procedure_report'])->name('litigation.reports.procedure.report');
            Route::post('/procedure_done/{id}', [Modules\Litigation\Http\Controllers\ReportsController::class, 'procedureDone'])->name('litigation.reports.procedure.done');
            //Opponent Trademarks Reports
            Route::get('/opponent-trademarks/select', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'reportSelect'])->name('litigation.opponent-trademarks.report.select');
            Route::get('/opponent-trademarks/report', [Modules\Litigation\Http\Controllers\OpponentTrademarkController::class, 'reportResult'])->name('litigation.opponent-trademarks.report.result');
            });
            
            // Tutorial routes
            Route::prefix('tutorial')->group(function () {
                Route::get('/', [Modules\Litigation\Http\Controllers\TutorialController::class, 'index'])->name('litigation.tutorial.index');
                Route::get('/test', [Modules\Litigation\Http\Controllers\TutorialController::class, 'test'])->name('litigation.tutorial.test');
                Route::get('/step/{stepId}', [Modules\Litigation\Http\Controllers\TutorialController::class, 'step'])->name('litigation.tutorial.step');
                Route::get('/progress', [Modules\Litigation\Http\Controllers\TutorialController::class, 'progress'])->name('litigation.tutorial.progress');
                Route::post('/progress', [Modules\Litigation\Http\Controllers\TutorialController::class, 'updateProgress'])->name('litigation.tutorial.update_progress');
                Route::post('/reset', [Modules\Litigation\Http\Controllers\TutorialController::class, 'reset'])->name('litigation.tutorial.reset');
                Route::get('/analytics', [Modules\Litigation\Http\Controllers\TutorialController::class, 'analytics'])->name('litigation.tutorial.analytics');
                Route::get('/export', [Modules\Litigation\Http\Controllers\TutorialController::class, 'exportProgress'])->name('litigation.tutorial.export');
            });
    });
});
