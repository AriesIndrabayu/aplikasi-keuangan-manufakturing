<?php

use App\Exceptions\Api\ApiExceptionMapper;
use App\Exceptions\Api\ExceptionLogContext;
use App\Http\Middleware\AuthenticateDeveloperB2B;
use App\Http\Middleware\DeveloperSignatureMiddleware;
use App\Http\Middleware\EnsureDeveloperAccount;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\ValidateLicense;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'developer.signature' => DeveloperSignatureMiddleware::class,
            'developer.b2b' => AuthenticateDeveloperB2B::class,
            'developer.account' => EnsureDeveloperAccount::class,
            'license' => ValidateLicense::class,
            'permission' => EnsurePermission::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        /*
        |--------------------------------------------------------------------------
        | Central API Exception Mapping
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            Throwable $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            Log::channel('api')->error(
                'API exception occurred.',
                ExceptionLogContext::make(
                    $exception,
                    $request,
                ),
            );

            return app(ApiExceptionMapper::class)
                ->render($exception);
        });

        /*
        |--------------------------------------------------------------------------
        | Standard API HTTP Response Mapping
        |--------------------------------------------------------------------------
        */

        // $exceptions->respond(function (Response $response) {

        //     if ($response->getStatusCode() === 403) {
        //         return app(ApiExceptionMapper::class)
        //             ->forbidden();
        //     }

        //     if ($response->getStatusCode() === 404) {
        //         return app(ApiExceptionMapper::class)
        //             ->notFound();
        //     }

        //     if ($response->getStatusCode() === 405) {
        //         return app(ApiExceptionMapper::class)
        //             ->methodNotAllowed();
        //     }

        //     return $response;
        // });
    })
    ->create();
