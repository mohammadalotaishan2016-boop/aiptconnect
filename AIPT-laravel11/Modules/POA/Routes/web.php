<?php

use Illuminate\Support\Facades\Route;
use Modules\POA\Http\Controllers\POAAgentController;
use Modules\POA\Http\Controllers\POABatchController;
use Modules\POA\Http\Controllers\POAClausesController;
use Modules\POA\Http\Controllers\POACountryNoteController;
use Modules\POA\Http\Controllers\POACountryRouteController;
use Modules\POA\Http\Controllers\POADashboardController;
use Modules\POA\Http\Controllers\POADocumentController;
use Modules\POA\Http\Controllers\POADraftController;
use Modules\POA\Http\Controllers\POAReportController;
use Modules\POA\Http\Controllers\POAScopeAdminController;
use Modules\POA\Http\Controllers\POASignatureController;
use Modules\POA\Http\Controllers\POATemplateController;
use Modules\POA\Http\Controllers\POAWizardController;

Route::get('/poa/fonts/{file}', function (string $file) {
    $allowed = [
        'LiberationSerif-Regular.ttf',
        'LiberationSerif-Bold.ttf',
        'LiberationSerif-Italic.ttf',
        'LiberationSerif-BoldItalic.ttf',
    ];
    if (! in_array($file, $allowed, true)) {
        abort(404);
    }

    $path = module_path('POA', 'Resources/fonts/'.$file);
    if (! is_file($path)) {
        abort(404);
    }

    return response()->file($path, [
        'Content-Type' => 'font/ttf',
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('file', 'LiberationSerif-[A-Za-z]+\.ttf')->name('poa.fonts');

Route::prefix('poa')->middleware(['auth'])->name('poa.')->group(function () {
    Route::get('/', [POADashboardController::class, 'index'])->name('dashboard');
    Route::get('/documents', [POADocumentController::class, 'index'])->name('documents.index');
    Route::delete('/documents/{reference}', [POADocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('/reports', [POAReportController::class, 'index'])->name('reports.index');

    Route::get('/documents/{reference}', [POADocumentController::class, 'show'])->name('documents.show');
    Route::put('/documents/{reference}/content', [POADocumentController::class, 'updateContent'])
        ->middleware('throttle:20,1')
        ->name('documents.update-content');
    Route::get('/documents/{reference}/download', [POADocumentController::class, 'download'])
        ->middleware('throttle:30,1')
        ->name('documents.download');

    Route::get('/by-country', [POABatchController::class, 'create'])->name('batches.create');
    Route::post('/by-country', [POABatchController::class, 'store'])->name('batches.store');
    Route::get('/by-country/{id}', [POABatchController::class, 'show'])->whereNumber('id')->name('batches.show');
    Route::get('/by-country/{id}/print', [POABatchController::class, 'print'])->whereNumber('id')->name('batches.print');

    Route::get('/create', [POAWizardController::class, 'create'])->name('wizard.create');
    Route::get('/applicants', [POAWizardController::class, 'applicants'])->name('wizard.applicants');
    Route::get('/templates-list', [POATemplateController::class, 'listForWizard'])->name('wizard.templates');
    Route::post('/preview', [POAWizardController::class, 'preview'])
        ->middleware('throttle:30,1')
        ->name('wizard.preview');
    Route::post('/store', [POAWizardController::class, 'store'])->name('wizard.store');

    Route::get('/sign/{reference}', [POASignatureController::class, 'show'])->name('sign.show');
    Route::post('/sign/{reference}', [POASignatureController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('sign.store');
    Route::post('/verify/{reference}', [POASignatureController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('sign.verify');

    Route::get('/reports/export', [POAReportController::class, 'export'])->name('reports.export');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/agents/create', [POAAgentController::class, 'create'])->name('agents.create');
        Route::post('/agents', [POAAgentController::class, 'store'])->name('agents.store');
        Route::get('/agents', [POAAgentController::class, 'index'])->name('agents.index');
        Route::get('/agents/{id}', [POAAgentController::class, 'show'])->name('agents.show');
        Route::get('/agents/{id}/edit', [POAAgentController::class, 'edit'])->name('agents.edit');
        Route::put('/agents/{id}', [POAAgentController::class, 'update'])->name('agents.update');
        Route::delete('/agents/{id}', [POAAgentController::class, 'destroy'])->name('agents.destroy');

        Route::get('/drafts/create', [POADraftController::class, 'create'])->name('drafts.create');
        Route::post('/drafts', [POADraftController::class, 'store'])->name('drafts.store');
        Route::get('/drafts', [POADraftController::class, 'index'])->name('drafts.index');
        Route::get('/drafts/{id}', [POADraftController::class, 'show'])->whereNumber('id')->name('drafts.show');
        Route::get('/drafts/{id}/edit', [POADraftController::class, 'edit'])->whereNumber('id')->name('drafts.edit');
        Route::put('/drafts/{id}', [POADraftController::class, 'update'])->whereNumber('id')->name('drafts.update');
        Route::delete('/drafts/{id}', [POADraftController::class, 'destroy'])->whereNumber('id')->name('drafts.destroy');

        Route::get('/country-routes', [POACountryRouteController::class, 'index'])->name('country-routes.index');
        Route::put('/country-routes', [POACountryRouteController::class, 'update'])->name('country-routes.update');

        Route::get('/notes/create', [POACountryNoteController::class, 'create'])->name('notes.create');
        Route::post('/notes', [POACountryNoteController::class, 'store'])->name('notes.store');
        Route::get('/notes', [POACountryNoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{id}', [POACountryNoteController::class, 'show'])->name('notes.show');
        Route::get('/notes/{id}/edit', [POACountryNoteController::class, 'edit'])->name('notes.edit');
        Route::put('/notes/{id}', [POACountryNoteController::class, 'update'])->name('notes.update');
        Route::delete('/notes/{id}', [POACountryNoteController::class, 'destroy'])->name('notes.destroy');

        Route::get('/actions', [POADashboardController::class, 'adminActions'])->name('actions');
        Route::get('/actions/create', [POAScopeAdminController::class, 'createAction'])->name('actions.create');
        Route::post('/actions', [POAScopeAdminController::class, 'storeAction'])->name('actions.store');
        Route::get('/actions/{id}/edit', [POAScopeAdminController::class, 'editAction'])->name('actions.edit');
        Route::put('/actions/{id}', [POAScopeAdminController::class, 'updateAction'])->name('actions.update');
        Route::delete('/actions/{id}', [POAScopeAdminController::class, 'destroyAction'])->name('actions.destroy');

        Route::get('/subjects', [POADashboardController::class, 'adminSubjects'])->name('subjects');
        Route::get('/subjects/{id}/edit', [POAScopeAdminController::class, 'editSubject'])->name('subjects.edit');
        Route::put('/subjects/{id}', [POAScopeAdminController::class, 'updateSubject'])->name('subjects.update');

        Route::get('/clauses/create', [POAClausesController::class, 'create'])->name('clauses.create');
        Route::post('/clauses', [POAClausesController::class, 'store'])->name('clauses.store');
        Route::get('/clauses', [POAClausesController::class, 'index'])->name('clauses.index');
        Route::get('/clauses/{poaClause}', [POAClausesController::class, 'show'])->name('clauses.show');
        Route::get('/clauses/{poaClause}/edit', [POAClausesController::class, 'edit'])->name('clauses.edit');
        Route::put('/clauses/{poaClause}', [POAClausesController::class, 'update'])->name('clauses.update');
        Route::patch('/clauses/{poaClause}/toggle-active', [POAClausesController::class, 'toggleActive'])->name('clauses.toggle-active');
        Route::delete('/clauses/{poaClause}', [POAClausesController::class, 'destroy'])->name('clauses.destroy');

        Route::get('/templates/create', [POATemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [POATemplateController::class, 'store'])->name('templates.store');
        Route::get('/templates', [POATemplateController::class, 'index'])->name('templates.index');
        Route::get('/templates/{id}', [POATemplateController::class, 'show'])->name('templates.show');
        Route::get('/templates/{id}/edit', [POATemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/templates/{id}', [POATemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{id}', [POATemplateController::class, 'destroy'])->name('templates.destroy');
    });
});

Route::redirect('/trademarks/poa/select', '/poa/create', 301)->middleware(['web', 'auth', 'permission:poa-document-create']);
Route::redirect('/trademarks/poa', '/poa/admin/templates', 301)->middleware(['web', 'auth', 'permission:poa-template-list']);
