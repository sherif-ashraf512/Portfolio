<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\CvController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1   (served under /api/v1)
|--------------------------------------------------------------------------
| Rate limiters are defined in App\Providers\AppServiceProvider.
*/
Route::prefix('v1')->group(function () {

    // ---- Public -------------------------------------------------------------
    // no-cache + ETag: the browser asks every time but gets a tiny 304 when nothing changed,
    // so edits from the dashboard show up immediately and unchanged data costs almost nothing
    Route::middleware(['throttle:api', 'cache.headers:public;no_cache;etag'])->group(function () {
        Route::get('projects', [ProjectController::class, 'index']);
        Route::get('projects/{slug}', [ProjectController::class, 'show']);
        Route::get('settings', [SettingController::class, 'show']);
    });

    // a file, not JSON: it sets its own cache headers
    Route::get('cv', [CvController::class, 'show'])->middleware('throttle:api');

    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact');

    // ---- Auth ---------------------------------------------------------------
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
        });
    });

    // ---- Owner only ---------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api'])->prefix('admin')->group(function () {
        Route::apiResource('projects', Admin\ProjectController::class)
            ->parameters(['projects' => 'project']);

        Route::apiResource('contacts', Admin\ContactController::class)
            ->only(['index', 'update', 'destroy']);

        Route::apiResource('kinds', Admin\KindController::class)->except('show');

        Route::get('stats', Admin\StatsController::class);
        Route::get('settings', [Admin\SettingController::class, 'show']);
        Route::put('settings', [Admin\SettingController::class, 'update']);
        Route::get('cv', [Admin\CvController::class, 'show']);
        Route::post('cv', [Admin\CvController::class, 'store']);
        Route::delete('cv', [Admin\CvController::class, 'destroy']);
        Route::put('profile', [Admin\ProfileController::class, 'update']);
    });
});
