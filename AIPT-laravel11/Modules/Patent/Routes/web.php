<?php

use Illuminate\Support\Facades\Route;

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



Route::prefix('patents')->name('patent.')->middleware([
        'web', 'auth', \Modules\Patent\Http\Middleware\SetPatentLocale::class,
        // ids used by int-typed actions must be digits: a non-numeric id is a 404 instead of a TypeError
        'numeric.ids:id,country_id,client_type,method_id,applicationId',
    ])
    ->group(function () {

    Route::get('/locale/{locale}', [\Modules\Patent\Http\Controllers\LocaleController::class, 'switch'])
        ->where('locale', 'ar|en')
        ->name('locale.switch');

    Route::get('/', [\Modules\Patent\Http\Controllers\DashboardController::class, 'index'])->name('patents');
    Route::get('/download-template', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'downloadTemplate'])->name('downloadTemplate');

    Route::get('/tickets', function () {
        return view('patent::tickets.index');
    })->name('tkts.index')->middleware('permission:patents-patent-list');
    Route::get('/staff-work', [\Modules\Patent\Http\Controllers\StaffWorkController::class, 'index'])->name('staff-work');
        Route::get('staff-work/pdf', [\Modules\Patent\Http\Controllers\StaffWorkController::class, 'exportPdf'])->name('staff.work.pdf');

    Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\ClientController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\Patent\Http\Controllers\ClientController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Patent\Http\Controllers\ClientController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\ClientController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\ClientController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\ClientController::class, 'destroy'])->name('destroy');
        Route::get('/fetch', [\Modules\Patent\Http\Controllers\ClientController::class, 'fetchAll'])->name('fetch');
        Route::get('/clients-data', [\Modules\Patent\Http\Controllers\ClientController::class, 'fetchAll'])->name('data'); // Optional duplicate route
        Route::post('/send-email', [\Modules\Patent\Http\Controllers\AssociateController::class, 'sendEmail'])->name('sendEmail');
        Route::get('/consolidate', [\Modules\Patent\Http\Controllers\ClientController::class, 'showConsolidationForm'])->name('consolidate.show');
        Route::post('/consolidate', [\Modules\Patent\Http\Controllers\ClientController::class, 'consolidateClients'])->name('consolidate')
            ->middleware('numeric.ids:target_client_id,source_client_ids');
    });
    // routes/web.php أو داخل ملف راوت موديول Patent
    Route::prefix('applicants')->name('applicants.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'index'])->name('index');
        Route::get('/data', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'data'])->name('data');
        Route::post('/', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'destroy'])->name('destroy');
        Route::get('/consolidate', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'showConsolidationForm'])->name('consolidate');
        Route::post('/consolidate', [\Modules\Patent\Http\Controllers\ApplicantController::class, 'consolidateApplicant'])->name('consolidate')
            ->middleware('numeric.ids:target_client_id,source_client_ids');
    });

    Route::prefix('methodes')->name('methodes.')->group(function () {

        // عرض الصفحة الرئيسية (Blade)
        Route::get('/', [\Modules\Patent\Http\Controllers\StatusController::class, 'index'])->name('index');

        // API لتحميل البيانات (JSON)
        Route::get('/data', [\Modules\Patent\Http\Controllers\StatusController::class, 'data'])->name('data');

        // عرض فورم الإضافة
        Route::get('/create', [\Modules\Patent\Http\Controllers\StatusController::class, 'create'])->name('create');

        // حفظ جديد
        Route::post('/', [\Modules\Patent\Http\Controllers\StatusController::class, 'store'])->name('store');

        // عرض البيانات للتعديل (AJAX)
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\StatusController::class, 'edit'])->name('edit');

        // تحديث الحالة
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\StatusController::class, 'update'])->name('update');

        // حذف
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\StatusController::class, 'destroy'])->name('destroy');
    });

    // routes/web.php
    Route::prefix('teams')->name('teams.')->group(function () {
        Route::get('/', '\Modules\Patent\Http\Controllers\TeamController@index')->name('index');
        Route::get('/create', '\Modules\Patent\Http\Controllers\TeamController@create')->name('create');
        Route::post('/store', '\Modules\Patent\Http\Controllers\TeamController@store')->name('store');
        Route::get('/{id}', '\Modules\Patent\Http\Controllers\TeamController@show')->name('show');
        Route::delete('/{id}', '\Modules\Patent\Http\Controllers\TeamController@destroy')->name('destroy');
        Route::get('{id}/edit', [\Modules\Patent\Http\Controllers\TeamController::class, 'edit'])->name('edit');
        Route::put('{id}', [\Modules\Patent\Http\Controllers\TeamController::class, 'update'])->name('update');
    });
    Route::prefix('applications')->group(function () {

        
    Route::get('/', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'index'])->name('applications.index');
    rOUte::get('/my-applications', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'myindex'])->name('user.application');    

         Route::get('/data', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'ajax'])->name('applications.data');
        Route::get('/my-applications/data', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'myajax'])->name('user.application.data');
    Route::get('/create', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'create'])->name('applications.create');
        Route::get('ajax', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'ajax'])->name('applications.ajax');

        Route::get('/get-data', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'getData'])->name('applications.getData');

        Route::post('/store', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'store'])->name('applications.store');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'edit'])->name('applications.edit');

        Route::PUT('/update/{id}', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'update'])->name('applications.update');

        Route::delete('/delete/{id}', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'destroy'])->name('applications.destroy');

        Route::get('/show/{id}', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'show'])->name('applications.show');
        // Route::get('/ajax', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'getApplicationsAjax'])->name('applications.ajax');

        Route::get('/country-details/{country_id}/edit', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'editCountryDetails'])
            ->name('applications.country-details.edit');

        Route::post('/country-details/{country_id}/update', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'updateCountryDetails'])
          ->name('applications.countrydetails.update');

        // Recursive sub-applications routes
        Route::post('/country-details/{country_id}/create-sub', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'createSubApplication'])
            ->name('applications.country-details.create-sub');


        Route::post('/import', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'importApplications'])->name('import.store');
   
   Route::post(
    '/applications/{id}/verify',
    [\Modules\Patent\Http\Controllers\ApplicationController::class, 'verifyApplication']
)->name('applications.verify');
   
        });


    Route::prefix('requirments')->name('requirements.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'index'])->name('index');
        Route::get('/data', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'data'])->name('data');
        Route::post('/', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'store'])->name('store');
        Route::get('edit/{id}', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'destroy'])->name('destroy');
        Route::post('/approve/{id}', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'approve'])->name('approve');
        Route::post('/disapprove/{id}', [\Modules\Patent\Http\Controllers\RequirmentController::class, 'disapprove'])->name('disapprove');
    });
    // Procedures
    Route::prefix('procedures')->name('procedures.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'index'])->name('index');
        Route::get('/data', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'data'])->name('data');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'edit'])->name('edit');
        Route::post('/', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'store'])->name('store');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'destroy'])->name('destroy');
        Route::get('/consolidate', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'showConsolidationForm'])->name('consolidate');
        Route::post('/consolidate', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'consolidateprocedures'])->name('consolidate')
            ->middleware('numeric.ids:target_procedure_id,source_procedure_ids');
        Route::get('/procedures-by-method/{method_id}', [\Modules\Patent\Http\Controllers\ProcedureController::class, 'getProcedures'])->name('by_method');

   
        });
    // Associates
    Route::prefix('associates')->name('associates.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\AssociateController::class, 'index'])->name('index');
        Route::get('/data', [\Modules\Patent\Http\Controllers\AssociateController::class, 'data'])->name('data');
        Route::post('/', [\Modules\Patent\Http\Controllers\AssociateController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\AssociateController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\AssociateController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\AssociateController::class, 'destroy'])->name('destroy');
        Route::post('/send-email', [\Modules\Patent\Http\Controllers\AssociateController::class, 'sendEmail'])->name('send_email');

        Route::get('/consolidate', [\Modules\Patent\Http\Controllers\AssociateController::class, 'showConsolidationForm'])->name('consolidate');
        Route::post('/consolidate', [\Modules\Patent\Http\Controllers\AssociateController::class, 'consolidateassociates'])->name('consolidate')
            ->middleware('numeric.ids:target_client_id,source_client_ids');
    });

    Route::prefix('service-types')->name('service_types.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'index'])->name('index');
        Route::get('/data', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'data'])->name('data');
        Route::post('/', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\ServiceTypeController::class, 'destroy'])->name('destroy');
    });

    // Tickets
    Route::prefix('tkts')->name('tkts.')->group(function () {
        Route::get('/index', fn() => 'Tickets')->name('placeholder')->middleware('permission:patents-patent-list');
    });

    Route::prefix('copyrights')->name('copyrights.')->group(function () {
        Route::get('/index', fn() => 'All Copyrights')->name('index')->middleware('permission:patents-patent-list');
    });



    // Utility Models
    Route::prefix('utility-models')->name('utility.')->group(function () {
        Route::get('/index', fn() => 'All Utility Models')->name('index')->middleware('permission:patents-patent-list');
    });
    Route::prefix('design')->name('design.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\DesignController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\Patent\Http\Controllers\DesignController::class, 'create'])->name('create');
        Route::get('/ajax', [\Modules\Patent\Http\Controllers\DesignController::class, 'ajax'])->name('ajax');
        Route::get('/show/{id}', [\Modules\Patent\Http\Controllers\DesignController::class, 'show'])->name('show');



        Route::post('/import', [\Modules\Patent\Http\Controllers\DesignController::class, 'importExcel'])->name('import');
Route::get(
    '/import-template',
    [\Modules\Patent\Http\Controllers\DesignController::class, 'downloadTemplate']
)->name('import.template');

        Route::post('/store', [\Modules\Patent\Http\Controllers\DesignController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\DesignController::class, 'edit'])->name('edit');
        Route::put('/{id}/update', [\Modules\Patent\Http\Controllers\DesignController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [\Modules\Patent\Http\Controllers\DesignController::class, 'destroy'])->name('destroy');

        Route::get('/country-details/{country_id}/edit', [\Modules\Patent\Http\Controllers\DesignController::class, 'editCountryDetails'])
            ->name('country-details.edit');

        Route::post('/country-details/{country_id}/update', [\Modules\Patent\Http\Controllers\DesignController::class, 'updateCountryDetails'])
            ->name('countrydetails.update');

        // Transaction Management Routes
        Route::get('/{id}/transactions', [\Modules\Patent\Http\Controllers\DesignController::class, 'transactions'])->name('transactions');
        Route::post('/{id}/transactions/create', [\Modules\Patent\Http\Controllers\DesignController::class, 'createTransaction'])->name('transactions.create');
        Route::post('/{id}/sync-transactions', [\Modules\Patent\Http\Controllers\DesignController::class, 'syncToTransactions'])->name('sync.transactions');

        // Report Routes
        Route::get('/report', [\Modules\Patent\Http\Controllers\DesignReportController::class, 'index'])->name('report');
        Route::get('/report/data', [\Modules\Patent\Http\Controllers\DesignReportController::class, 'getData'])->name('report.data');
        Route::get('/report/export/excel', [\Modules\Patent\Http\Controllers\DesignReportController::class, 'exportExcel'])->name('report.export.excel');
        Route::get('/report/export/pdf', [\Modules\Patent\Http\Controllers\DesignReportController::class, 'exportPdf'])->name('report.export.pdf');
    });
    // Requirments
    Route::prefix('requests')->name('requests.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\RequestController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\Patent\Http\Controllers\RequestController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Patent\Http\Controllers\RequestController::class, 'store'])->name('store');
        Route::get('/{id}', [\Modules\Patent\Http\Controllers\RequestController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\RequestController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\RequestController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\RequestController::class, 'destroy'])->name('destroy');
    });
    Route::get('/search', [\Modules\Patent\Http\Controllers\SearchController::class, 'index'])->name('search');
    Route::get('search/export/pdf', [\Modules\Patent\Http\Controllers\SearchController::class, 'exportPdf'])->name('search.export.pdf');
    Route::get('search/export/excel', [\Modules\Patent\Http\Controllers\SearchController::class, 'exportExcel'])->name('search.export.excel');

    // Excel Import Page
    Route::get('/import-view', [\Modules\Patent\Http\Controllers\ApplicationController::class, 'importView'])->name('import-view');
    Route::get('country-deadlines', [\Modules\Patent\Http\Controllers\CountryDeadlineController::class, 'index'])->name('country_deadlines.index');
    Route::get('country-deadlines/data', [\Modules\Patent\Http\Controllers\CountryDeadlineController::class, 'data'])->name('country_deadlines.data');
    Route::post('country-deadlines/update', [\Modules\Patent\Http\Controllers\CountryDeadlineController::class, 'updateDeadline'])->name('country_deadlines.update');
    Route::get('/dashboard', [\Modules\Patent\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/stats', [\Modules\Patent\Http\Controllers\DashboardController::class, 'stats'])->name('dashboard.stats');
    Route::get('deadlines', [\Modules\Patent\Http\Controllers\DeadlineController::class, 'index'])->name('deadlines.index');
    Route::get('deadlines/ajax', [\Modules\Patent\Http\Controllers\DeadlineController::class, 'ajax'])->name('deadlines.ajax');

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\PatentNotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [\Modules\Patent\Http\Controllers\PatentNotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/read-all', [\Modules\Patent\Http\Controllers\PatentNotificationController::class, 'markAllRead'])->name('read-all');
        Route::get('/open/{id}', [\Modules\Patent\Http\Controllers\PatentNotificationController::class, 'open'])->name('open');
        Route::get('/{id}', [\Modules\Patent\Http\Controllers\PatentNotificationController::class, 'show'])->name('show');
    });
    Route::put('/country-details/{id}/done', [\Modules\Patent\Http\Controllers\DeadlineController::class, 'markDone'])->name('applications.country-details.done');
    Route::resource('client-types', \Modules\Patent\Http\Controllers\ClientTypeController::class);
    Route::get('/feescalculator', function () { return view('patent::feescalculator');})->name('feescalculator')->middleware('permission:patents-patent-list');

    // Annual Fees Routes
    Route::prefix('annual-fees')->name('annual-fees.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'store'])->name('store');
        Route::get('/generate-all', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'generateAll'])->name('generate-all');
        Route::get('/dashboard', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'dashboard'])->name('dashboard');
        Route::get('/export', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'export'])->name('export');
        Route::post('/send-notifications', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'sendNotifications'])->name('send-notifications');
        Route::post('/update-overdue', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'updateOverdueStatuses'])->name('update-overdue');

        Route::get('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/mark-paid', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'markAsPaid'])->name('mark-paid');
        Route::post('/{id}/mark-paid', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'markAsPaid'])->name('mark-paid-post');

        // Enhanced Production Features
        Route::post('/{id}/client-confirmation', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'processClientConfirmation'])->name('client-confirmation');
        Route::post('/{id}/installment-plan', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'createInstallmentPlan'])->name('installment-plan');
        Route::post('/{id}/mark-installment-paid', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'markInstallmentPaid'])->name('mark-installment-paid');
        Route::post('/waivers/{id}/approve', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'approveWaiver'])->name('approve-waiver');
        Route::post('/waivers/{id}/reject', [\Modules\Patent\Http\Controllers\AnnualFeeController::class, 'rejectWaiver'])->name('reject-waiver');
    });

    // Annual Fees Management (Production-Ready)
    Route::prefix('annual-fees-management')->name('annual-fees-management.')->group(function () {
        // Dashboard and Main Views (Static routes FIRST)
        Route::get('/', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'dashboard'])->name('dashboard');
        Route::get('/list', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'index'])->name('index');
        Route::get('/reports', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'reports'])->name('reports');
        Route::get('/client-confirmation', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'clientConfirmation'])->name('client-confirmation');
        Route::get('/create', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'create'])->name('create');
        Route::get('/export/data', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'export'])->name('export');
        Route::get('/statistics', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'getStatistics'])->name('statistics');
        Route::get('/portfolio-probability', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'getPortfolioProbability'])->name('portfolio-probability');
        Route::get('/probability-analytics', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'probabilityAnalytics'])->name('probability-analytics');
        Route::get('/export/ex', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'exportDeadlines'])->name('exportDeadlines');

        // POST routes (no {id} conflict)
        Route::post('/', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'store'])->name('store');
        Route::post('/bulk-store', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'bulkStore'])->name('bulk-store');
        Route::post('/generate', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'generateDeadlines'])->name('generate');
        Route::post('/update-overdue', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'updateOverdueStatuses'])->name('update-overdue');
        Route::post('/bulk-action', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/calculate-fees', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'calculateFeesPreview'])->name('calculate-fees');
        Route::get('/year-generation/preview', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'yearGenerationPreview'])->name('year-generation.preview');
        Route::post('/year-generation/execute', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'yearGenerationExecute'])->name('year-generation.execute');
        
        // Dynamic {id} routes LAST (to avoid conflicts with static routes)
        Route::get('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'show'])->name('show')->where('id', '[0-9]+');
        Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'edit'])->name('edit')->where('id', '[0-9]+');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'update'])->name('update')->where('id', '[0-9]+');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'destroy'])->name('destroy')->where('id', '[0-9]+');
        Route::get('/{id}/probability', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'getPaymentProbability'])->name('probability')->where('id', '[0-9]+');
        Route::post('/{id}/send-confirmation', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'sendConfirmationRequest'])->name('send-confirmation')->where('id', '[0-9]+');
        Route::post('/{id}/process-confirmation', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'processConfirmation'])->name('process-confirmation')->where('id', '[0-9]+');
        Route::post('/{id}/payment-workflow', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'paymentWorkflow'])->name('payment-workflow')->where('id', '[0-9]+');
        Route::post('/{id}/payment', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'recordPayment'])->name('record-payment')->where('id', '[0-9]+');
        Route::post('/{id}/create-transaction', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'createTransaction'])->name('create-transaction')->where('id', '[0-9]+');
        Route::post('/{id}/toggle-closed', [\Modules\Patent\Http\Controllers\AnnualFeeManagementController::class, 'toggleClosed'])->name('toggle-closed')->where('id', '[0-9]+');
    });

    // Official Fee Rules Routes
    Route::prefix('official-fees')->name('official-fees.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'index'])->name('index');
        Route::get('/tutorial', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'tutorial'])->name('tutorial');
        Route::get('/create', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'store'])->name('store');

        // API routes must be registered before /{id}
        Route::get('/api/by-country-type', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'getByCountryAndType'])->name('api.by-country-type');
        Route::post('/api/preview-penalty', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'previewPenalty'])->name('api.preview-penalty');
        Route::post('/api/preview-due-dates', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'previewDueDates'])->name('api.preview-due-dates');

        Route::get('/{id}', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'show'])->name('show')->where('id', '[0-9]+');
        Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'edit'])->name('edit')->where('id', '[0-9]+');
        Route::put('/{id}', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'update'])->name('update')->where('id', '[0-9]+');
        Route::delete('/{id}', [\Modules\Patent\Http\Controllers\OfficialFeeController::class, 'destroy'])->name('destroy')->where('id', '[0-9]+');
    });

    // Application Change Tracking Routes
    Route::prefix('changes')->name('changes.')->group(function () {
        Route::get('/analytics', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'analytics'])->name('analytics');
        Route::get('/application/{applicationId}', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'applicationChanges'])->name('application');
        Route::get('/export/{applicationId}', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'export'])->name('export');
        Route::get('/details/{changeId}', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'changeDetails'])->name('details');
        Route::get('/recent', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'recentChanges'])->name('recent');
        Route::get('/compare/{applicationId}', [\Modules\Patent\Http\Controllers\ApplicationChangeController::class, 'compareVersions'])->name('compare');
    });

    // Patent Transactions Routes
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/patent/{patentId}', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'index'])->name('index');
        Route::get('/patent/{patentId}/create', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'create'])->name('create');
        Route::post('/patent/{patentId}', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'store'])->name('store');
        Route::get('/patent/{patentId}/{transactionId}', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'show'])->name('show');
        Route::get('/patent/{patentId}/{transactionId}/edit', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'edit'])->name('edit');
        Route::put('/patent/{patentId}/{transactionId}', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'update'])->name('update');
        Route::delete('/patent/{patentId}/{transactionId}', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'destroy'])->name('destroy');

        // AJAX: Update client assignment for a transaction
        Route::post('/patent/{patentId}/{transactionId}/update-client', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'updateClient'])->name('update-client');

        // Transaction Actions
        Route::post('/patent/{patentId}/{transactionId}/approve', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'approve'])->name('approve');
        Route::post('/patent/{patentId}/{transactionId}/reject', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'reject'])->name('reject');
        Route::post('/patent/{patentId}/{transactionId}/mark-paid', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'markAsPaid'])->name('mark-paid');


         Route::post('/patent/{patentId}/{transactionId}/accapprove', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'acc_approve'])->name('acc_approve');
        Route::post('/patent/{patentId}/{transactionId}/accreject', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'accreject'])->name('acc_reject');
        // AJAX Routes
        Route::get('/currencies', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'fetchCurrencies'])->name('currencies');
        Route::get('/exchange-rate', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'getExchangeRate'])->name('exchange-rate');
        Route::get('/available-currencies', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'getAvailableCurrencies'])->name('available-currencies');
        
        // Role-Based Approval Routes
        Route::get('/role-dashboard', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'getRoleDashboard'])->name('role-dashboard');
        Route::get('/pending-for-role', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'getPendingTransactionsForRole'])->name('pending-for-role');
        Route::get('/waiting', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'getWaitingTransactions'])->name('waiting');
        
        // Debug Routes
        Route::get('/patent/{patentId}/{transactionId}/test-approval', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'testApprovalWorkflow'])->name('test-approval');
        Route::get('/patent/{patentId}/{transactionId}/debug-approval', [\Modules\Patent\Http\Controllers\PatentTransactionController::class, 'debugApprovalWorkflow'])->name('debug-approval');
    });

    // Reports Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'index'])->name('index');
        Route::get('/summary', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'summary'])->name('summary');
        Route::get('/detailed', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'detailed'])->name('detailed');
        Route::get('/financial', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'financial'])->name('financial');
        Route::get('/patent/{patentId}', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'patent'])->name('patent');

        // Advanced Analytics Routes
        Route::get('/transaction-analysis', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'transactionAnalysis'])->name('transaction-analysis');
        Route::get('/probability-analysis', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'probabilityAnalysis'])->name('probability-analysis');
        Route::get('/forecasting', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'forecasting'])->name('forecasting');

        // Export Routes
        Route::get('/export/pdf/{reportType}', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/export/excel/{reportType}', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/csv/{reportType}', [\Modules\Patent\Http\Controllers\PatentTransactionReportController::class, 'exportCsv'])->name('export-csv');
 

    });
});
