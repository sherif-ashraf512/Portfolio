<?php

use Illuminate\Support\Facades\Route;

// API-only application: the root just answers "I'm alive" (handy for uptime checks).
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'status' => 'ok',
]));
