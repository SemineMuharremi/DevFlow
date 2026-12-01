<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    require __DIR__.'/api/auth.php';
    require __DIR__.'/api/organizations.php';
    require __DIR__.'/api/projects.php';
    require __DIR__.'/api/issues.php';
    require __DIR__.'/api/sprints.php';
    require __DIR__.'/api/collaboration.php';
    require __DIR__.'/api/analytics.php';
    require __DIR__.'/api/ai.php';
});
