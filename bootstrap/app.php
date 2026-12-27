<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Laravel's own messages for these statuses are in English and not translatable.
        $exceptions->respond(function (Response $response) {
            if (! $response instanceof JsonResponse) {
                return $response;
            }

            $data = $response->getData(true);
            $message = match ($response->getStatusCode()) {
                401 => ($data['message'] ?? '') ?: 'Unauthenticated.',
                403 => ($data['message'] ?? '') ?: 'This action is unauthorized.',
                404 => 'The requested resource was not found.',
                405 => 'This method is not allowed.',
                default => null,
            };

            return $message ? $response->setData([...$data, 'message' => __($message)]) : $response;
        });
    })->create();
