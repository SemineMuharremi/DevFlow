<?php

use App\Modules\Issues\Http\Controllers\IssueActivityController;
use App\Modules\Issues\Http\Controllers\IssueController;
use App\Modules\Issues\Http\Controllers\IssueDependencyController;
use App\Modules\Issues\Http\Controllers\IssuePriorityController;
use App\Modules\Issues\Http\Controllers\IssueStatusController;
use App\Modules\Issues\Http\Controllers\LabelController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('/organizations/{organization}')->group(function () {
        Route::get('/statuses', [IssueStatusController::class, 'index']);
        Route::post('/statuses', [IssueStatusController::class, 'store']);
        Route::patch('/statuses/{status}', [IssueStatusController::class, 'update']);
        Route::delete('/statuses/{status}', [IssueStatusController::class, 'destroy']);

        Route::get('/priorities', [IssuePriorityController::class, 'index']);
        Route::post('/priorities', [IssuePriorityController::class, 'store']);
        Route::patch('/priorities/{priority}', [IssuePriorityController::class, 'update']);
        Route::delete('/priorities/{priority}', [IssuePriorityController::class, 'destroy']);

        Route::get('/labels', [LabelController::class, 'index']);
        Route::post('/labels', [LabelController::class, 'store']);
        Route::patch('/labels/{label}', [LabelController::class, 'update']);
        Route::delete('/labels/{label}', [LabelController::class, 'destroy']);
    });
});

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::prefix('/projects/{project}/issues')->group(function () {
        Route::get('/', [IssueController::class, 'index']);
        Route::post('/', [IssueController::class, 'store']);
        Route::get('/{issue}', [IssueController::class, 'show']);
        Route::patch('/{issue}', [IssueController::class, 'update']);
        Route::delete('/{issue}', [IssueController::class, 'destroy']);

        Route::get('/{issue}/dependencies', [IssueDependencyController::class, 'index']);
        Route::post('/{issue}/dependencies', [IssueDependencyController::class, 'store']);
        Route::delete('/{issue}/dependencies/{dependency}', [IssueDependencyController::class, 'destroy']);

        Route::get('/{issue}/activity', [IssueActivityController::class, 'index']);
    });
});
