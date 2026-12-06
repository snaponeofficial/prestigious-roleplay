<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin\AnnouncementController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DiscordOAuthController;
use App\Http\Controllers\Api\Integration\FiveMSyncController;
use App\Http\Controllers\Api\PublicContentController;
use App\Http\Controllers\Api\SupportTicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/auth/discord/redirect', [DiscordOAuthController::class, 'redirect'])->middleware('throttle:20,1');
    Route::post('/auth/discord/callback', [DiscordOAuthController::class, 'callback'])->middleware('throttle:20,1');

    Route::get('/server/status', [PublicContentController::class, 'serverStatus'])->middleware('throttle:60,1');
    Route::get('/server/statistics', [PublicContentController::class, 'serverStatistics'])->middleware('throttle:60,1');
    Route::get('/players', [PublicContentController::class, 'players'])->middleware('throttle:60,1');
    Route::get('/announcements', [PublicContentController::class, 'announcements']);
    Route::get('/patch-notes', [PublicContentController::class, 'patchNotes']);
    Route::get('/rules', [PublicContentController::class, 'rules']);
    Route::get('/staff', [PublicContentController::class, 'staff']);
    Route::get('/streamers', [PublicContentController::class, 'streamers']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/account', [AccountController::class, 'show']);
        Route::post('/account/link-code', [AccountController::class, 'linkCode'])->middleware('throttle:5,1');
        Route::get('/support-tickets', [SupportTicketController::class, 'index']);
        Route::post('/support-tickets', [SupportTicketController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/support-tickets/{ticket}', [SupportTicketController::class, 'show']);
        Route::post('/support-tickets/{ticket}/messages', [SupportTicketController::class, 'message'])->middleware('throttle:20,1');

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
        Route::post('/link-account', [FiveMSyncController::class, 'linkAccount']);
    });
});
