<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\AuthController; // Disabled - requires database
use App\Http\Controllers\SampleController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'TestLog API is running without database',
        'timestamp' => now()->toISOString(),
        'features' => [
            'RabbitMQ Logging',
            'Request/Response Tracking',
            'File-based Sessions & Cache'
        ]
    ]);
});

// Sample controller routes for testing RabbitMQ logging
Route::get('/', [SampleController::class, 'index']);
Route::post('/', [SampleController::class, 'testPost']); // Add POST to root
Route::post('/test', [SampleController::class, 'testPost']);
Route::get('/test-error', [SampleController::class, 'testError']);
Route::get('/rabbitmq-status', [SampleController::class, 'rabbitMQStatus']);

// Auth routes disabled - require database
// Route::post('/register', [AuthController::class, 'register']);
// Route::post('/login', [AuthController::class, 'login']);
// Route::post('/logout', [AuthController::class, 'logout']);
// Route::post('/verify-token', [AuthController::class, 'verifyToken']);
// Route::get('/users', [AuthController::class, 'getAllUsers']);
// Route::get('/users/{id}', [AuthController::class, 'getUserById']);
// Route::patch('/users/{id}', [AuthController::class, 'updateUserById']);