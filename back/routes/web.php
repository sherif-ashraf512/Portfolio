<?php

use App\Http\Controllers\Web\ProjectPageController;
use App\Http\Controllers\Web\SitemapController;
use Illuminate\Support\Facades\Route;

// Public pages for visitors and crawlers alike: no session, no cookies.
Route::withoutMiddleware('web')->group(function () {
    Route::get('projects/{slug}', [ProjectPageController::class, 'arabic']);
    Route::get('en/projects/{slug}', [ProjectPageController::class, 'english']);
    Route::get('sitemap.xml', SitemapController::class);
});

// API-only application: the root just answers "I'm alive" (handy for uptime checks).
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'status' => 'ok',
]));
