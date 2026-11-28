<?php

use Illuminate\Support\Facades\Route;
use Modules\FeeManagement\Http\Controllers\FeeTypeController;
use Modules\FeeManagement\Http\Controllers\HistoryController;
use Modules\FeeManagement\Http\Controllers\AttorneyFeeController;
use Modules\FeeManagement\Http\Controllers\FeeCategoryController;
use Modules\FeeManagement\Http\Controllers\FeeScheduleController;
use Modules\FeeManagement\Http\Controllers\OfficialFeeController;
use Modules\FeeManagement\Http\Controllers\FeeManagementController;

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

Route::prefix('fee-management')->middleware(['auth'])->name('feemanagement.')->group(function() {
    // Dashboard
    Route::get('/', [FeeManagementController::class, 'index'])->name('index');
    Route::get('/search', [FeeManagementController::class, 'search'])->name('search');
    Route::get('/pending-approvals', [FeeManagementController::class, 'pendingApprovals'])->name('pending-approvals');
    Route::get('/reports', [FeeManagementController::class, 'reports'])->name('reports');
    Route::get('/advancedSearch', [FeeManagementController::class, 'searchReport'])->name('advanced-Search');
    Route::post('/search-advanced', [FeeManagementController::class, 'advancedSearch'])
        ->name('search.advanced');


  
    // Fee Categories
    Route::prefix('categories')->name('categories.')->group(function() {
        Route::get('/', [FeeCategoryController::class, 'index'])->name('index');
        Route::get('/create', [FeeCategoryController::class, 'create'])->name('create');
        Route::post('/', [FeeCategoryController::class, 'store'])->name('store');
        Route::get('/{category}', [FeeCategoryController::class, 'show'])->name('show');
        Route::get('/{category}/edit', [FeeCategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [FeeCategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [FeeCategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{category}/toggle-status', [FeeCategoryController::class, 'toggleStatus'])->name('toggle-status');
    });
Route::get('/country-actions', [FeeManagementController::class, 'countryActions'])->name('country-actions');
    // Fee Types
    Route::prefix('fee-types')->name('fee-types.')->group(function() {
        Route::get('/', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'create'])->name('create');
        Route::post('/', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'store'])->name('store');
        Route::get('/{feeType}', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'show'])->name('show');
        Route::get('/{feeType}/edit', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'edit'])->name('edit');
        Route::put('/{feeType}', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'update'])->name('update');
        Route::delete('/{feeType}', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'destroy'])->name('destroy');
        Route::post('/{feeType}/toggle-status', [\Modules\FeeManagement\Http\Controllers\FeeTypeController::class, 'toggleStatus'])->name('toggle-status');
   
   
        });

    // Official Fees
    Route::prefix('official-fees')->name('official-fees.')->group(function() {
        Route::get('/', [OfficialFeeController::class, 'index'])->name('index');
        
        // Import/Export Routes (must come before /{officialFee} to avoid conflicts)
        Route::get('/import', [OfficialFeeController::class, 'showImport'])->name('import');
        Route::post('/import', [OfficialFeeController::class, 'import'])->name('import.process');
        Route::get('/template', [OfficialFeeController::class, 'downloadTemplate'])->name('template');
        Route::get('/export', [OfficialFeeController::class, 'export'])->name('export');
        Route::post('/advanced-export', [OfficialFeeController::class, 'advancedExport'])
    ->name('advanced-export');
        // Currency API
        Route::get('/fetch-currencies', [OfficialFeeController::class, 'fetchCurrencies'])->name('fetch-currencies');
        
        Route::get('/create', [OfficialFeeController::class, 'create'])->name('create');
        Route::post('/', [OfficialFeeController::class, 'store'])->name('store');
        Route::get('/{officialFee}', [OfficialFeeController::class, 'show'])->name('show');
        Route::get('/{officialFee}/edit', [OfficialFeeController::class, 'edit'])->name('edit');
        Route::put('/{officialFee}', [OfficialFeeController::class, 'update'])->name('update');
        Route::delete('/{officialFee}', [OfficialFeeController::class, 'destroy'])->name('destroy');
        Route::post('/{officialFee}/approve', [OfficialFeeController::class, 'approve'])->name('approve');
        Route::post('/{officialFee}/supersede', [OfficialFeeController::class, 'supersede'])->name('supersede');
    });

    // Attorney Fees
    Route::prefix('attorney-fees')->name('attorney-fees.')->group(function() {
        Route::get('/', [AttorneyFeeController::class, 'index'])->name('index');
        
        // Import/Export Routes (must come before /{attorneyFee} to avoid conflicts)
        Route::get('/import', [AttorneyFeeController::class, 'showImport'])->name('import');
        Route::post('/import', [AttorneyFeeController::class, 'import'])->name('import.process');
        Route::get('/template', [AttorneyFeeController::class, 'downloadTemplate'])->name('template');
        Route::get('/export', [AttorneyFeeController::class, 'export'])->name('export');
        Route::post('/advanced-export', [AttorneyFeeController::class, 'advancedExport'])
    ->name('advanced-export');
        // Currency API
        Route::get('/fetch-currencies', [AttorneyFeeController::class, 'fetchCurrencies'])->name('fetch-currencies');
        
        Route::get('/create', [AttorneyFeeController::class, 'create'])->name('create');
        Route::post('/', [AttorneyFeeController::class, 'store'])->name('store');
        Route::get('/{attorneyFee}', [AttorneyFeeController::class, 'show'])->name('show');
        Route::get('/{attorneyFee}/export-pdf', [AttorneyFeeController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/{attorneyFee}/export-word', [AttorneyFeeController::class, 'exportWord'])->name('export-word');
        Route::get('/{attorneyFee}/edit', [AttorneyFeeController::class, 'edit'])->name('edit');
        Route::put('/{attorneyFee}', [AttorneyFeeController::class, 'update'])->name('update');
        Route::delete('/{attorneyFee}', [AttorneyFeeController::class, 'destroy'])->name('destroy');
        Route::post('/{attorneyFee}/approve', [AttorneyFeeController::class, 'approve'])->name('approve');
    });

    // Fee Schedules
    Route::prefix('schedules')->name('schedules.')->group(function() {
        Route::get('/', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'create'])->name('create');
        Route::post('/', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'store'])->name('store');
        Route::get('/{schedule}', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'show'])->name('show');
        Route::get('/{schedule}/edit', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'edit'])->name('edit');
        Route::put('/{schedule}', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'update'])->name('update');
        Route::delete('/{schedule}', [\Modules\FeeManagement\Http\Controllers\FeeScheduleController::class, 'destroy'])->name('destroy');
    });

    // Fee Reports
    Route::prefix('reports')->name('reports.')->group(function() {
        Route::get('/', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'index'])->name('index');

        // Fee Schedule Preview (country + category quotation table)
        Route::get('/fee-schedule', [\Modules\FeeManagement\Http\Controllers\FeeSchedulePreviewController::class, 'show'])->name('fee-schedule');
        Route::post('/fee-schedule/pdf', [\Modules\FeeManagement\Http\Controllers\FeeSchedulePreviewController::class, 'pdf'])->name('fee-schedule.pdf');

        // Data Explorer
        Route::get('/data-explorer', [\Modules\FeeManagement\Http\Controllers\FeeDataExplorerController::class, 'index'])->name('data-explorer');
        Route::get('/available-options', [\Modules\FeeManagement\Http\Controllers\FeeDataExplorerController::class, 'getAvailableOptions'])->name('available-options');
        
        // Official Fees Report
        Route::get('/official-fees', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'officialFeesReport'])->name('official-fees');
        Route::get('/official-fees/export', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'exportOfficialFees'])->name('official-fees.export');
        
        // Attorney Fees Report
        Route::get('/attorney-fees', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'attorneyFeesReport'])->name('attorney-fees');
        Route::get('/attorney-fees/export', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'exportAttorneyFees'])->name('attorney-fees.export');
        
        // Combined Report
        Route::get('/combined', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'combinedReport'])->name('combined');
        Route::get('/combined/export', [\Modules\FeeManagement\Http\Controllers\FeeReportController::class, 'exportCombined'])->name('combined.export');
    });
     Route::get('history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('history/{id}', [HistoryController::class, 'show'])->name('history.show');
});
