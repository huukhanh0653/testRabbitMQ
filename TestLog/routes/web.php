<?php

use Illuminate\Support\Facades\Route;

// Redirect to API
Route::get('/', function () {
    return response()->json([
        'message' => 'TestLog API - Lightweight logging service',
        'api_base' => '/api',
        'documentation' => '/api/info',
        'health' => '/api/health'
    ]);
});

// Fallback for any web routes
Route::fallback(function () {
    return response()->json([
        'message' => 'This is an API-only application. Please use /api endpoints.',
        'api_base' => '/api'
    ], 404);
});
