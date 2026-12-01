<?php

use App\Modules\Ai\Http\Controllers\AiAssistantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant', 'throttle:ai'])->prefix('ai')->group(function () {
    Route::post('/issues/{issue}/generate-description', [AiAssistantController::class, 'generateDescription']);
    Route::post('/issues/{issue}/suggest-priority', [AiAssistantController::class, 'suggestPriority']);
    Route::post('/issues/{issue}/breakdown-subtasks', [AiAssistantController::class, 'breakdownSubtasks']);
    Route::post('/projects/{project}/summary', [AiAssistantController::class, 'projectSummary']);
    Route::post('/projects/{project}/risks', [AiAssistantController::class, 'projectRisks']);

    Route::get('/requests', [AiAssistantController::class, 'index']);
    Route::get('/requests/{aiRequest}', [AiAssistantController::class, 'show']);
});
