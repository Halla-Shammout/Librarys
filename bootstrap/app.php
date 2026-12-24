<?php

use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Middleware\EnsureLibraryManager;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api/app')
                ->group(base_path('routes/api_app.php'));

            Route::middleware('api')
                ->prefix('api/dashboard')
                ->group(base_path('routes/api_dashboard.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'managed.branch' => EnsureActiveManagedBranch::class,
            'managed.library' => EnsureLibraryManager::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => __('messages.too_many_attempts'),
                ], 429);
            }
        });
    })->create();
