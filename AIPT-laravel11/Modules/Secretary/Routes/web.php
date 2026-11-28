<?php

use Illuminate\Support\Facades\Route;
use Modules\Secretary\Http\Controllers\SecretaryTicketController;
use Modules\Secretary\Http\Controllers\SecretaryTicketCommentController;
use Modules\Secretary\Http\Controllers\SecretaryAnalyticsController;
use Modules\Secretary\Http\Controllers\SecretaryReportController;
use Modules\Secretary\Http\Controllers\PriorityController;
use Modules\Secretary\Http\Controllers\CategoryController;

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

Route::prefix('secretary')->name('secretary.')->middleware(['auth', 'web'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [SecretaryTicketController::class, 'dashboard'])->name('dashboard');
    
    // Tickets Routes
    Route::get('tickets/{ticket}/pdf', [SecretaryTicketController::class, 'exportPdf'])->name('tickets.pdf');
        Route::get('tickets/{ticket}/Jpg', [SecretaryTicketController::class, 'exportJpg'])->name('tickets.jpg');
    Route::get('tickets/dashbord/manger', [SecretaryTicketController::class, 'dashbordmangeticket'])->name('manger.dashbord');
        Route::get('tickets/manger/all', [SecretaryTicketController::class, 'ticketManager'])->name('manger');


    
    Route::get('tickets/{ticket}/attachments/{index}', [SecretaryTicketController::class, 'downloadAttachment'])
        ->name('tickets.attachments.download')
        ->where('index', '[0-9]+');
    Route::delete('tickets/{ticket}/attachments/{index}', [SecretaryTicketController::class, 'deleteAttachment'])
        ->name('tickets.attachments.delete')
        ->where('index', '[0-9]+');
    Route::get('tickets/{ticket}/comments/{comment}/attachments/{index}', [SecretaryTicketCommentController::class, 'downloadAttachment'])
        ->name('tickets.comments.attachments.download')
        ->where('index', '[0-9]+');
    Route::get('tickets/lookups/users', [SecretaryTicketController::class, 'lookupUsers'])->name('tickets.lookups.users');
    Route::get('tickets/lookups/trademarks', [SecretaryTicketController::class, 'lookupTrademarks'])->name('tickets.lookups.trademarks');
    Route::get('tickets/lookups/litigations', [SecretaryTicketController::class, 'lookupLitigations'])->name('tickets.lookups.litigations');
    Route::get('tickets/lookups/patents', [SecretaryTicketController::class, 'lookupPatents'])->name('tickets.lookups.patents');
    Route::get('tickets/lookups/prep-clients', [SecretaryTicketController::class, 'lookupPrepClients'])->name('tickets.lookups.prep_clients');
    Route::get('tickets/lookups/prep-agents', [SecretaryTicketController::class, 'lookupPrepAgents'])->name('tickets.lookups.prep_agents');
    Route::get('tickets/lookups/prep-countries', [SecretaryTicketController::class, 'lookupPrepCountries'])->name('tickets.lookups.prep_countries');
    Route::resource('tickets', SecretaryTicketController::class);
  
    // Ticket Actions
        Route::get('tickets/{ticket}/assign', [SecretaryTicketController::class, 'assign'])->name('tickets.assign');

    Route::post('tickets/{ticket}/status', [SecretaryTicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('tickets/{ticket}/suggested-solutions', [SecretaryTicketController::class, 'updateSuggestedSolutions'])->name('tickets.suggested-solutions');
    Route::post('tickets/{ticket}/atty-instructions/recordings', [SecretaryTicketController::class, 'storeAttyInstructionRecording'])->name('tickets.atty-recordings.store');
    Route::get('tickets/{ticket}/atty-instructions/recordings/{index}', [SecretaryTicketController::class, 'downloadAttyInstructionRecording'])
        ->name('tickets.atty-recordings.download')
        ->where('index', '[0-9]+');
    Route::post('tickets/{ticket}/priority', [SecretaryTicketController::class, 'updatePriority'])->name('tickets.priority');
    
    // Comments Routes
    Route::post('tickets/{ticket}/comments', [SecretaryTicketCommentController::class, 'store'])->name('tickets.comments.store');
    Route::put('comments/update/{comment}', [SecretaryTicketCommentController::class, 'update'])->name('comments.update');

    Route::delete('comments/{comment}', [SecretaryTicketCommentController::class, 'destroy'])->name('comments.destroy');
    
    // Analytics Routes
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', [SecretaryAnalyticsController::class, 'index'])->name('index');
        Route::get('/statistics', [SecretaryAnalyticsController::class, 'getStatistics'])->name('statistics');
    });
    
    // Reports Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [SecretaryReportController::class, 'index'])->name('index');
        Route::get('/performance', function () {
            return view('secretary::reports.performance');
        })->name('performance')->middleware('permission:secretary-report-performance');
        
        Route::get('/analytics', [SecretaryAnalyticsController::class, 'index'])->name('analytics');
        
        Route::post('/generate', [SecretaryReportController::class, 'generate'])->name('generate');
        Route::post('/export', [SecretaryReportController::class, 'export'])->name('export');
        Route::post('/email', [SecretaryReportController::class, 'email'])->name('email');
    });
    
    // Settings Routes
    Route::prefix('settings')->name('settings.')->group(function () {
        // Category Management Routes
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::patch('/categories/{id}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        
        // Priority Management Routes
        Route::get('/priorities', [PriorityController::class, 'index'])->name('priorities');
        Route::post('/priorities', [PriorityController::class, 'store'])->name('priorities.store');
        Route::put('/priorities/{id}', [PriorityController::class, 'update'])->name('priorities.update');
        Route::delete('/priorities/{id}', [PriorityController::class, 'destroy'])->name('priorities.destroy');
        Route::patch('/priorities/{id}/toggle-status', [PriorityController::class, 'toggleStatus'])->name('priorities.toggle-status');
    });
});

