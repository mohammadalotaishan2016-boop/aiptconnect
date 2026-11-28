<?php
/**
 * Enhanced Product Search Routes
 * 
 * Copy these routes and paste them into routes/web.php
 * 
 * Location: After existing recogniser routes (around line 100+)
 */

use App\Http\Controllers\EnhancedProductSearchController;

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
    
    Route::post('/excel/{batchId}/search', [EnhancedProductSearchController::class, 'searchExcelProducts'])
        ->name('excel.search');
    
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

// API Routes (Optional - for external integrations)
Route::middleware(['auth:sanctum'])->prefix('api/v2/recogniser')->name('api.recogniser.')->group(function () {
    
    // Enhanced search API
    Route::post('/search', [EnhancedProductSearchController::class, 'apiSearch'])
        ->name('search');
});

