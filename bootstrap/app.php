<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Application;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Middleware\AccessTokenMiddleware;
use App\Http\Middleware\JeepAccessTokenMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.token' => AccessTokenMiddleware::class,
            'auth.jeep' => JeepAccessTokenMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, Request $request) {
            $isCsrf = $e instanceof TokenMismatchException;
            $isHttp419 = $e instanceof HttpException && $e->getStatusCode() === 419;

            if (! $isCsrf && ! $isHttp419) {
                return null; // let others render
            }

            // Try to log out only if guard is stateful
            $guard = Auth::guard(config('auth.defaults.guard', 'web'));
            if ($guard instanceof StatefulGuard) {
                $guard->logout();
            }

            // Always reset session & CSRF
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            // JSON/AJAX?
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You have been logout, due to inactivity. Please login again.',
                ], 419);
            }

            // Build login URL (+ fallback + query flag)
            try {
                $loginUrl = route('login', ['timeout' => 1]);
            } catch (\Throwable $t) {
                $loginUrl = url('/login?timeout=1');
            }

            return redirect()->guest($loginUrl)
                ->with('error', 'You have been logout, due to inactivity. Please login again.');
        });
    })->create();
