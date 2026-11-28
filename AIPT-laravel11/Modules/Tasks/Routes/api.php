<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->prefix('tasks')->group(function () {
    Route::get('/me', fn (Request $r) => $r->user());
});
