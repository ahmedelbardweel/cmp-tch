<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureApiEmailIsVerified;
use App\Http\Middleware\EnsureApprovedDevice;
use App\Http\Middleware\EnsureStoreIsOpen;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ProtectAdmins;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->prepend(SecurityHeaders::class);

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
        ]);

        // It only says that someone is here, and must be heard from a page left open for hours
        $middleware->validateCsrfTokens(except: ['present']);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'permission' => CheckPermission::class,
            'protect.admins' => ProtectAdmins::class,
            'approved.device' => EnsureApprovedDevice::class,
            'api.verified' => EnsureApiEmailIsVerified::class,
            'store.open' => EnsureStoreIsOpen::class,
            'api.auth' => AuthenticateApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Without this, a page that asks too often opens the framework's error window
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $message = 'محاولات كثيرة في وقت قصير. انتظر دقيقة ثم حاول من جديد.';

            return match (true) {
                (bool) $request->header('X-Inertia') => back()->with('error', $message),
                $request->expectsJson() || $request->is('api/*') => response()->json(['message' => $message], 429, $e->getHeaders()),
                default => null,
            };
        });
    })->create();
