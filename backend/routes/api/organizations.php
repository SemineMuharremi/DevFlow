<?php

use App\Modules\Organizations\Http\Controllers\OrganizationActivityController;
use App\Modules\Organizations\Http\Controllers\OrganizationController;
use App\Modules\Organizations\Http\Controllers\OrganizationInvitationController;
use App\Modules\Organizations\Http\Controllers\OrganizationMemberController;
use App\Modules\Organizations\Http\Controllers\OrganizationSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/invitations/{token}/accept', [OrganizationInvitationController::class, 'accept']);

    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::post('/organizations', [OrganizationController::class, 'store']);

    Route::prefix('/organizations/{organization}')->group(function () {
        Route::get('/', [OrganizationController::class, 'show']);
        Route::patch('/', [OrganizationController::class, 'update']);

        Route::get('/members', [OrganizationMemberController::class, 'index']);
        Route::patch('/members/{member}', [OrganizationMemberController::class, 'update']);
        Route::delete('/members/{member}', [OrganizationMemberController::class, 'destroy']);

        Route::get('/invitations', [OrganizationInvitationController::class, 'index']);
        Route::post('/invitations', [OrganizationInvitationController::class, 'store']);
        Route::delete('/invitations/{invitation}', [OrganizationInvitationController::class, 'destroy']);

        Route::get('/settings', [OrganizationSettingController::class, 'show']);
        Route::patch('/settings', [OrganizationSettingController::class, 'update']);

        Route::get('/activity', [OrganizationActivityController::class, 'index']);
    });
});
