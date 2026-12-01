<?php

use App\Modules\Analytics\Http\Controllers\OrganizationAnalyticsController;
use App\Modules\Analytics\Http\Controllers\ProjectAnalyticsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/organizations/{organization}/analytics/overview', [OrganizationAnalyticsController::class, 'overview']);
});

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/projects/{project}/analytics/overview', [ProjectAnalyticsController::class, 'overview']);
    Route::get('/projects/{project}/analytics/velocity', [ProjectAnalyticsController::class, 'velocity']);
});
