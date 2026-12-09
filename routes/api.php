<?php

use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminStationController;
use App\Http\Controllers\Admin\AdminStreamController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\NowPlayingController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Radio Mobile App
|--------------------------------------------------------------------------
|
| All public routes are rate-limited to 60 req/min.
| All admin routes require Sanctum token authentication.
|
*/

Route::prefix('v1')->middleware(['api', 'throttle:60,1'])->group(function () {

    // ── Public Routes ─────────────────────────────────────────────────────────

    // Radio Stations
    Route::get('/stations', [StationController::class, 'index']);
    Route::get('/stations/{station}', [StationController::class, 'show']);

    // Live Metadata
    Route::get('/now-playing/{stream}', [NowPlayingController::class, 'show']);

    // News (proxied from the WordPress site configured in app settings)
    Route::get('/news', [NewsController::class, 'index']);
    Route::get('/news/{identifier}', [NewsController::class, 'show'])->where('identifier', '[^/]+');

    // App Settings
    Route::get('/settings', [SettingsController::class, 'index']);

    // Device Token Registration (push notifications)
    Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens/{token}', [DeviceTokenController::class, 'destroy']);

    // ── Admin Authentication ──────────────────────────────────────────────────

    Route::post('/admin/login', [AuthController::class, 'login']);

    // ── Protected Admin Routes ────────────────────────────────────────────────

    Route::middleware('auth:sanctum')->prefix('admin')->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Station Management
        Route::apiResource('stations', AdminStationController::class);
        Route::post('stations/{station}/logo', [AdminStationController::class, 'uploadLogo']);

        // Stream Management
        Route::apiResource('streams', AdminStreamController::class);

        // Push Notifications
        Route::apiResource('notifications', AdminNotificationController::class);
        Route::post('notifications/{notification}/send', [AdminNotificationController::class, 'send']);

        // App Settings
        Route::get('settings', [AdminSettingsController::class, 'index']);
        Route::put('settings', [AdminSettingsController::class, 'update']);

        // Analytics
        Route::get('analytics', [AdminAnalyticsController::class, 'index']);
    });
});
