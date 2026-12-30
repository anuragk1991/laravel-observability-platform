<?php

use App\Http\Controllers\DatabaseProbeController;
use App\Http\Controllers\DispatchDemoJobController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => config('app.name'),
    ]);
})->name('health');

Route::post('/jobs', DispatchDemoJobController::class)->name('jobs.dispatch');
Route::get('/diagnostics/database', DatabaseProbeController::class)->name('diagnostics.database');
