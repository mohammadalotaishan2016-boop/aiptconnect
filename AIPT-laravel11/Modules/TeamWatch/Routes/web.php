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
    Route::prefix('tmw')->group(function() {
        Route::get('/', [Modules\TeamWatch\Http\Controllers\TeamWatchController::class, 'index'])->name('tmw.index');

        // Drafts CRUD 
        Route::group(['prefix' => 'drafts'], function() {
            Route::get('/index', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'index'])->name('tmw.drafts.index');
            Route::get('/add', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'create'])->name('tmw.drafts.create');
            Route::post('/store', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'store'])->name('tmw.drafts.store');
            Route::get('/show/{id}', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'show'])->name('tmw.drafts.show');
            Route::delete('/delete/{id}', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'destroy'])->name('tmw.drafts.delete');
            Route::get('/edit/{id}', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'edit'])->name('tmw.drafts.edit');
            Route::put('/update/{id}', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'update'])->name('tmw.drafts.update'); 
            Route::get('/autofiled', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'autofiled'])->name('tmw.drafts.autofiled'); 

            // Mail export
            Route::get('export-oft', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'exportOftFile'])->name('tmw.drafts.exportOftFile');
            Route::get('mail/{id}', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'draftMail'])->name('tmw.drafts.mail');
            
            // Legacy route - redirects to new search
            Route::get('tm', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'tm'])->name('tmw.tm.index');
        });

        // Professional Trademark Search
        Route::group(['prefix' => 'trademark'], function() {
            // Main search page with advanced filters
            Route::get('/search', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'trademarkSearch'])->name('tmw.trademark.search');
            
            // Search suggestions for autocomplete (AJAX)
            Route::get('/suggestions', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'searchSuggestions'])->name('tmw.trademark.suggestions');
            
            // Export search results
            Route::get('/export', [Modules\TeamWatch\Http\Controllers\DraftsController::class, 'exportSearchResults'])->name('tmw.trademark.export');
        });
    });
});