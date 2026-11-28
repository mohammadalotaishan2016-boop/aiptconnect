<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| External Data API (signed requests via api.integration middleware)
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:60,1', 'api.integration'])->prefix('external')->group(function () {
    // New multi-source endpoint (dropdown page)
    Route::get('/data', [\App\Http\Controllers\ExternalDataController::class, 'index']);
    Route::get('/sources', [\App\Http\Controllers\ExternalDataController::class, 'sources']);
    // Legacy endpoint documented in READMES.md (consolidated client list)
    Route::get('/clients', [\App\Http\Controllers\ExternalDataController::class, 'clients']);
});
