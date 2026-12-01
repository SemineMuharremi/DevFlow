<?php

use App\Modules\Sprints\Http\Controllers\SprintController;
use App\Modules\Sprints\Http\Controllers\SprintIssueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::prefix('/projects/{project}/sprints')->group(function () {
        Route::get('/', [SprintController::class, 'index']);
        Route::post('/', [SprintController::class, 'store']);
        Route::get('/{sprint}', [SprintController::class, 'show']);
        Route::patch('/{sprint}', [SprintController::class, 'update']);
        Route::post('/{sprint}/start', [SprintController::class, 'start']);
        Route::post('/{sprint}/close', [SprintController::class, 'close']);
        Route::get('/{sprint}/burndown', [SprintController::class, 'burndown']);

        Route::post('/{sprint}/issues', [SprintIssueController::class, 'store']);
        Route::delete('/{sprint}/issues/{issue}', [SprintIssueController::class, 'destroy']);
    });
});
