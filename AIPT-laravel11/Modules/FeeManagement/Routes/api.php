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


// API Routes - Ready for implementation
// Uncomment when API controllers are created

// Route::prefix('fee-management')->middleware(['auth:sanctum'])->group(function() {
//     // Fee Categories API
//     Route::apiResource('categories', \Modules\FeeManagement\Http\Controllers\Api\FeeCategoryApiController::class);
//     
//     // Fee Types API
//     Route::apiResource('fee-types', \Modules\FeeManagement\Http\Controllers\Api\FeeTypeApiController::class);
//     
//     // Official Fees API
//     Route::apiResource('official-fees', \Modules\FeeManagement\Http\Controllers\Api\OfficialFeeApiController::class);
//     Route::post('official-fees/{id}/approve', [\Modules\FeeManagement\Http\Controllers\Api\OfficialFeeApiController::class, 'approve']);
//     Route::post('official-fees/{id}/supersede', [\Modules\FeeManagement\Http\Controllers\Api\OfficialFeeApiController::class, 'supersede']);
//     
//     // Attorney Fees API
//     Route::apiResource('attorney-fees', \Modules\FeeManagement\Http\Controllers\Api\AttorneyFeeApiController::class);
//     Route::post('attorney-fees/{id}/approve', [\Modules\FeeManagement\Http\Controllers\Api\AttorneyFeeApiController::class, 'approve']);
//     
//     // Fee Schedules API
//     Route::apiResource('schedules', \Modules\FeeManagement\Http\Controllers\Api\FeeScheduleApiController::class);
//     
//     // Search API
//     Route::get('search', [\Modules\FeeManagement\Http\Controllers\Api\FeeSearchApiController::class, 'search']);
//     
//     // Statistics API
//     Route::get('statistics', [\Modules\FeeManagement\Http\Controllers\Api\FeeStatisticsApiController::class, 'index']);
//     
//     // Fee History API
//     Route::get('history/{modelType}/{modelId}', [\Modules\FeeManagement\Http\Controllers\Api\FeeHistoryApiController::class, 'show']);
// });
