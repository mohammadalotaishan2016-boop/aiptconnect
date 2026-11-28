<?php

use Illuminate\Support\Facades\Route;
use Modules\ClientPortal\Http\Controllers\AuthController;
use Modules\ClientPortal\Http\Controllers\DashboardController;
use Modules\ClientPortal\Http\Controllers\TrademarksController;
use Modules\ClientPortal\Http\Controllers\PatentsController;
use Modules\ClientPortal\Http\Controllers\CasesController;
use Modules\ClientPortal\Http\Controllers\NotesController;
use Modules\ClientPortal\Http\Controllers\ProfileController;
use Modules\ClientPortal\Http\Controllers\AccountingStatementsController;
use Modules\ClientPortal\Http\Controllers\PoaController;
use Modules\ClientPortal\Http\Controllers\LanguageController;
use Modules\ClientPortal\Http\Controllers\GuideController;
use Modules\ClientPortal\Http\Controllers\UpdatesController;
use Modules\ClientPortal\Http\Controllers\Admin\ClientUpdateController;

/*
|--------------------------------------------------------------------------
| Client Portal Web Routes
|--------------------------------------------------------------------------
*/

// Guest routes (not authenticated)
Route::post('/client/language', [LanguageController::class, 'update'])
    ->middleware(['web', 'client.locale'])
    ->name('client.language');

Route::get('/client/guide', [GuideController::class, 'show'])
    ->middleware(['web', 'client.locale'])
    ->name('client.guide');

Route::group(['middleware' => ['web', 'client.locale', 'guest:client'], 'prefix' => 'client', 'as' => 'client.'], function () {
    // Login
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    
    // Password Reset
    Route::get('/reset-password', [AuthController::class, 'showResetPasswordForm'])->name('password.request');
    Route::post('/reset-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showNewPasswordForm'])->name('password.reset');
    Route::post('/reset-password/{token}', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Admin routes (for staff to manage portal)
Route::group(['middleware' => ['web', 'auth'], 'prefix' => 'admin/client-portal', 'as' => 'admin.client-portal.'], function () {
    // Admin Dashboard
    Route::get('/dashboard', [\Modules\ClientPortal\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('dashboard');
    
    // Client Management
    Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'index'])->name('index');
        Route::get('/create', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'create'])->name('create');
        Route::post('/', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'store'])->name('store');
        Route::get('/{id}', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'update'])->name('update');
        Route::delete('/{id}', [\Modules\ClientPortal\Http\Controllers\Admin\ClientManagementController::class, 'destroy'])->name('destroy');
    });
    
    Route::prefix('updates')->name('updates.')->group(function () {
        Route::get('/', [ClientUpdateController::class, 'index'])->name('index');
        Route::post('/pdf-summary', [ClientUpdateController::class, 'pdfSummary'])->name('pdf-summary');
        Route::get('/create', [ClientUpdateController::class, 'create'])->name('create');
        Route::post('/', [ClientUpdateController::class, 'store'])->name('store');
        Route::get('/{update}', [ClientUpdateController::class, 'show'])->whereNumber('update')->name('show');
        Route::get('/{update}/pdf', [ClientUpdateController::class, 'pdf'])->whereNumber('update')->name('pdf');
        Route::get('/{update}/edit', [ClientUpdateController::class, 'edit'])->name('edit');
        Route::put('/{update}', [ClientUpdateController::class, 'update'])->name('update');
        Route::delete('/{update}', [ClientUpdateController::class, 'destroy'])->name('destroy');
        Route::post('/{update}/publish', [ClientUpdateController::class, 'publish'])->name('publish');
        Route::post('/{update}/unpublish', [ClientUpdateController::class, 'unpublish'])->name('unpublish');
        Route::get('/{update}/acknowledgements', [ClientUpdateController::class, 'acknowledgements'])->name('acknowledgements');
    });

    // Activity Logs
    Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
        Route::get('/', [\Modules\ClientPortal\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('index');
        Route::get('/export', [\Modules\ClientPortal\Http\Controllers\Admin\ActivityLogController::class, 'export'])->name('export');
    });
    
    // Notes Management
    Route::prefix('notes')->name('notes.')->group(function () {
        Route::get('/', [\Modules\ClientPortal\Http\Controllers\Admin\NoteManagementController::class, 'index'])->name('index');
        Route::post('/{id}/resolve', [\Modules\ClientPortal\Http\Controllers\Admin\NoteManagementController::class, 'resolve'])->name('resolve');
        Route::post('/{id}/unresolve', [\Modules\ClientPortal\Http\Controllers\Admin\NoteManagementController::class, 'unresolve'])->name('unresolve');
        Route::post('/{id}/response', [\Modules\ClientPortal\Http\Controllers\Admin\NoteManagementController::class, 'addResponse'])->name('response');
        Route::delete('/{id}', [\Modules\ClientPortal\Http\Controllers\Admin\NoteManagementController::class, 'destroy'])->name('destroy');
    });
});

// Authenticated routes
Route::group(['middleware' => ['web', 'client.locale', 'auth:client', 'client.poa.profile'], 'prefix' => 'client', 'as' => 'client.'], function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])->name('dashboard.chart-data');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/logo', [ProfileController::class, 'updateLogo'])->name('profile.logo.update');
    Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password.change');

    Route::get('/updates', [UpdatesController::class, 'index'])->name('updates.index');
    Route::get('/updates/{update}', [UpdatesController::class, 'show'])->whereNumber('update')->name('updates.show');
    Route::post('/updates/{update}/acknowledge', [UpdatesController::class, 'acknowledge'])->whereNumber('update')->name('updates.acknowledge');

    // Notes (General)
    Route::get('/notes', [NotesController::class, 'index'])->name('notes.index');
    Route::get('/notes/{id}/attachments/{index}', [NotesController::class, 'downloadAttachment'])
        ->whereNumber('id')
        ->whereNumber('index')
        ->name('notes.attachment');
    Route::post('/notes', [NotesController::class, 'store'])->name('notes.store');
    Route::put('/notes/{id}', [NotesController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{id}', [NotesController::class, 'destroy'])->name('notes.destroy');

    Route::prefix('poa')->name('poa.')->group(function () {
        Route::get('/create', [PoaController::class, 'create'])->name('create');
        Route::get('/templates', [PoaController::class, 'templates'])->name('templates');
        Route::post('/preview', [PoaController::class, 'preview'])->name('preview');
        Route::post('/store', [PoaController::class, 'store'])->name('store');
        Route::get('/created/{reference}/download', [PoaController::class, 'download'])->name('download');
        Route::get('/created/{reference}/sign', [PoaController::class, 'signForm'])->name('sign');
        Route::post('/created/{reference}/sign', [PoaController::class, 'signStore'])->name('sign.store');
        Route::get('/created/{reference}', [PoaController::class, 'created'])->name('created');
    });

    // Trademarks (requires trademark access)
    Route::group(['middleware' => 'check.client.access:trademark', 'prefix' => 'trademarks', 'as' => 'trademarks.'], function () {
        Route::get('/', [TrademarksController::class, 'index'])->name('index');
        Route::get('/{id}', [TrademarksController::class, 'show'])->name('show');
        Route::get('/{id}/download/{documentType}', [TrademarksController::class, 'downloadDocument'])->name('download');
    });

    // Patents (requires patent access)
    Route::group(['middleware' => 'check.client.access:patent', 'prefix' => 'patents', 'as' => 'patents.'], function () {
        Route::get('/', [PatentsController::class, 'index'])->name('index');
        Route::get('/{id}', [PatentsController::class, 'show'])->name('show');
    });

    // Litigation Cases (requires litigation access)
    Route::group(['middleware' => 'check.client.access:litigation', 'prefix' => 'cases', 'as' => 'cases.'], function () {
        Route::get('/', [CasesController::class, 'index'])->name('index');
        Route::get('/{id}', [CasesController::class, 'show'])->name('show');
    });

    // Accounting Statements (requires accounting access)
    Route::group(['middleware' => 'check.client.access:accounting', 'prefix' => 'accounting/statements', 'as' => 'accounting.statements.'], function () {
        Route::get('/', [AccountingStatementsController::class, 'index'])->name('index');
        Route::get('/{id}', [AccountingStatementsController::class, 'show'])->name('show');
        Route::get('/{id}/export-atb-pdf', [AccountingStatementsController::class, 'exportAtbPdf'])->name('export-atb-pdf');
    });
});
