<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin\AnnouncementController;
use App\Http\Controllers\Api\Admin\CommunityController as AdminCommunityController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\DiscordAutomationController;
use App\Http\Controllers\Api\Admin\FinanceController;
use App\Http\Controllers\Api\Admin\LeaderboardSeasonController;
use App\Http\Controllers\Api\Admin\PatchNoteController;
use App\Http\Controllers\Api\Admin\RuleController;
use App\Http\Controllers\Api\Admin\SettingsController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommunityController;
use App\Http\Controllers\Api\DiscordOAuthController;
use App\Http\Controllers\Api\Integration\FiveMSyncController;
use App\Http\Controllers\Api\LoadingScreenPatchNoteController;
use App\Http\Controllers\Api\PrestigiousPortalController;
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
    Route::get('/players/{character}', [PublicContentController::class, 'playerProfile'])->whereNumber('character')->middleware('throttle:60,1');
    Route::get('/leaderboards', [PublicContentController::class, 'leaderboards'])->middleware('throttle:60,1');
    Route::get('/leaderboard-seasons', [PublicContentController::class, 'leaderboardSeasons'])->middleware('throttle:60,1');
    Route::get('/hall-of-prestige', [PublicContentController::class, 'hallOfPrestige'])->middleware('throttle:60,1');
    Route::get('/announcements', [PublicContentController::class, 'announcements']);
    Route::get('/announcements/{announcement:slug}', [PublicContentController::class, 'announcement']);
    Route::get('/patch-notes', [PublicContentController::class, 'patchNotes']);
    Route::get('/patch-notes/{patchNote:slug}', [PublicContentController::class, 'patchNote']);
    Route::get('/loading-screen/patch-notes', LoadingScreenPatchNoteController::class)->middleware('throttle:120,1');
    Route::get('/prestigious', PrestigiousPortalController::class)->middleware('throttle:120,1');
    Route::get('/rules', [PublicContentController::class, 'rules']);
    Route::get('/staff', [PublicContentController::class, 'staff']);
    Route::get('/staff/{staffMember:slug}', [PublicContentController::class, 'staffProfile']);
    Route::get('/streamers', [PublicContentController::class, 'streamers']);
    Route::get('/donation-packages', [PublicContentController::class, 'donationPackages']);
    Route::get('/community', [CommunityController::class, 'overview']);
    Route::get('/community/events', [CommunityController::class, 'events']);
    Route::get('/community/organizations', [CommunityController::class, 'organizations']);
    Route::get('/community/organizations/{organization:slug}', [CommunityController::class, 'organization']);
    Route::get('/community/surveys', [CommunityController::class, 'surveys']);
    Route::get('/community/media', [CommunityController::class, 'media']);
    Route::get('/character-avatars/{filename}', [PublicContentController::class, 'characterAvatar'])->where('filename', '[a-f0-9]{32}\.(png|jpg)');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/account', [AccountController::class, 'show']);
        Route::patch('/account/characters/{character}/privacy', [AccountController::class, 'updatePrivacy']);
        Route::post('/account/notifications/read', [AccountController::class, 'readNotifications']);
        Route::get('/account/notifications', [AccountController::class, 'notifications']);
        Route::get('/community/applications', [CommunityController::class, 'applications']);
        Route::post('/community/applications', [CommunityController::class, 'apply'])->middleware('throttle:5,1');
        Route::post('/community/surveys/{survey}/vote', [CommunityController::class, 'vote'])->middleware('throttle:20,1');
        Route::post('/community/media', [CommunityController::class, 'submitMedia'])->middleware('throttle:5,1');
        Route::get('/support-tickets', [SupportTicketController::class, 'index']);
        Route::post('/support-tickets', [SupportTicketController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/support-tickets/{ticket}', [SupportTicketController::class, 'show']);
        Route::post('/support-tickets/{ticket}/messages', [SupportTicketController::class, 'message'])->middleware('throttle:20,1');

        Route::prefix('admin')->group(function (): void {
            Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view');
            Route::delete('/announcements', [AnnouncementController::class, 'clear'])->middleware('permission:announcements.manage');
            Route::apiResource('announcements', AnnouncementController::class)
                ->except('show')
                ->middleware('permission:announcements.manage');
            Route::post('/announcements/{announcement}/discord', [AnnouncementController::class, 'sendDiscord'])->middleware('permission:announcements.manage');
            Route::apiResource('patch-notes', PatchNoteController::class)
                ->except('show')
                ->middleware('permission:patch-notes.manage');
            Route::post('/patch-notes/{patchNote}/discord', [PatchNoteController::class, 'sendDiscord'])->middleware('permission:patch-notes.manage');
            Route::middleware('permission:settings.manage')->prefix('settings')->group(function (): void {
                Route::get('/', [SettingsController::class, 'show']);
                Route::put('/', [SettingsController::class, 'update']);
                Route::post('/discord/test', [SettingsController::class, 'test'])->middleware('throttle:5,1');
            });
            Route::middleware('permission:rules.manage')->prefix('rules')->group(function (): void {
                Route::get('/', [RuleController::class, 'index']);
                Route::post('/sync-gitbook', [RuleController::class, 'sync'])->middleware('throttle:2,1');
                Route::post('/categories', [RuleController::class, 'storeCategory']);
                Route::put('/categories/{ruleCategory}', [RuleController::class, 'updateCategory']);
                Route::delete('/categories/{ruleCategory}', [RuleController::class, 'destroyCategory']);
                Route::post('/items', [RuleController::class, 'storeRule']);
                Route::put('/items/{rule}', [RuleController::class, 'updateRule']);
                Route::delete('/items/{rule}', [RuleController::class, 'destroyRule']);
            });
            Route::apiResource('staff', StaffController::class)->except('show')->middleware('permission:staff.manage');
            Route::apiResource('users', AdminUserController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:users.manage');
            Route::middleware('permission:users.manage')->prefix('leaderboard-seasons')->group(function (): void {
                Route::get('/', [LeaderboardSeasonController::class, 'index']);
                Route::post('/', [LeaderboardSeasonController::class, 'store']);
                Route::delete('/', [LeaderboardSeasonController::class, 'clear']);
                Route::post('/{season}/activate', [LeaderboardSeasonController::class, 'activate']);
                Route::post('/{season}/finalize', [LeaderboardSeasonController::class, 'finalize']);
            });
            Route::middleware('permission:community.manage')->prefix('community')->group(function (): void {
                Route::get('/', [AdminCommunityController::class, 'index']);
                Route::patch('/applications/{application}', [AdminCommunityController::class, 'reviewApplication']);
                Route::post('/events', [AdminCommunityController::class, 'storeEvent']);
                Route::put('/events/{event}', [AdminCommunityController::class, 'updateEvent']);
                Route::delete('/events/{event}', [AdminCommunityController::class, 'destroyEvent']);
                Route::post('/organizations', [AdminCommunityController::class, 'storeOrganization']);
                Route::put('/organizations/{organization}', [AdminCommunityController::class, 'updateOrganization']);
                Route::delete('/organizations/{organization}', [AdminCommunityController::class, 'destroyOrganization']);
                Route::post('/surveys', [AdminCommunityController::class, 'storeSurvey']);
                Route::put('/surveys/{survey}', [AdminCommunityController::class, 'updateSurvey']);
                Route::delete('/surveys/{survey}', [AdminCommunityController::class, 'destroySurvey']);
                Route::patch('/media/{media}', [AdminCommunityController::class, 'reviewMedia']);
                Route::delete('/media/{media}', [AdminCommunityController::class, 'destroyMedia']);
            });
            Route::middleware(['permission:finance.manage', 'finance.admin'])->prefix('finance')->group(function (): void {
                Route::get('/', [FinanceController::class, 'index']);
                Route::post('/packages', [FinanceController::class, 'storePackage']);
                Route::patch('/packages/{package}', [FinanceController::class, 'updatePackage']);
                Route::post('/donations', [FinanceController::class, 'storeDonation']);
                Route::patch('/donations/{donation}', [FinanceController::class, 'updateDonation']);
                Route::post('/expenses', [FinanceController::class, 'storeExpense']);
            });
            Route::middleware('permission:discord-automations.manage')->prefix('discord/automations')->group(function (): void {
                Route::get('/', [DiscordAutomationController::class, 'index']);
                Route::post('/pause', [DiscordAutomationController::class, 'pause']);
                Route::post('/manual', [DiscordAutomationController::class, 'manual'])->middleware('throttle:10,1');
                Route::post('/destinations', [DiscordAutomationController::class, 'storeDestination']);
                Route::put('/destinations/{destination}', [DiscordAutomationController::class, 'updateDestination']);
                Route::delete('/destinations/{destination}', [DiscordAutomationController::class, 'destroyDestination']);
                Route::post('/destinations/{destination}/test', [DiscordAutomationController::class, 'testDestination'])->middleware('throttle:5,1');
                Route::post('/rules', [DiscordAutomationController::class, 'storeRule']);
                Route::put('/rules/{rule}', [DiscordAutomationController::class, 'updateRule']);
                Route::patch('/rules/{rule}/toggle', [DiscordAutomationController::class, 'toggleRule']);
                Route::delete('/rules/{rule}', [DiscordAutomationController::class, 'destroyRule']);
                Route::post('/rules/{rule}/preview', [DiscordAutomationController::class, 'preview']);
            });
        });
    });

    Route::prefix('integrations/fivem')->middleware(['fivem.signature', 'throttle:120,1'])->group(function (): void {
        Route::post('/heartbeat', [FiveMSyncController::class, 'heartbeat']);
        Route::post('/player-events', [FiveMSyncController::class, 'playerEvents']);
        Route::post('/avatar', [FiveMSyncController::class, 'avatar']);
        Route::post('/automation-events', [FiveMSyncController::class, 'automationEvent']);
    });
});
