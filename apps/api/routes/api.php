<?php

use App\Http\Controllers\Api\Admin\AnnouncementController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Integration\FiveMSyncController;
use App\Http\Controllers\Api\PublicContentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/server/status', [PublicContentController::class, 'serverStatus'])->middleware('throttle:60,1');
    Route::get('/server/statistics', [PublicContentController::class, 'serverStatistics'])->middleware('throttle:60,1');
    Route::get('/players', [PublicContentController::class, 'players'])->middleware('throttle:60,1');
    Route::get('/announcements', [PublicContentController::class, 'announcements']);
    Route::get('/patch-notes', [PublicContentController::class, 'patchNotes']);
    Route::get('/rules', [PublicContentController::class, 'rules']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::prefix('admin')->group(function (): void {
            Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view');
            Route::apiResource('announcements', AnnouncementController::class)
                ->except('show')
                ->middleware('permission:announcements.manage');
        });
    });

    Route::prefix('integrations/fivem')->middleware(['fivem.signature', 'throttle:120,1'])->group(function (): void {
        Route::post('/heartbeat', [FiveMSyncController::class, 'heartbeat']);
        Route::post('/player-events', [FiveMSyncController::class, 'playerEvents']);
    });
});
