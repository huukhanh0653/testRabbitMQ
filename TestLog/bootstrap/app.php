<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apply logging middleware to ALL requests (web + api)
        $middleware->append(\App\Http\Middleware\LogRequests::class);
        
        // API-specific middleware
        $middleware->api(prepend: [
            // LogRequests is already applied globally above
        ]);
        
        // Force JSON responses for API
        $middleware->append(\App\Http\Middleware\ForceJsonResponse::class);
        
        // Remove web-specific middleware
        $middleware->remove([
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Force JSON error responses
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => $e->getMessage(),
                    'code' => $e->getCode() ?: 500
                ], 500);
            }
            throw $e;
        });
    })->create();
