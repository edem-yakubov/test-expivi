<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Shared\Domain\Exception\DomainException;
use Modules\Shared\Infrastructure\Http\ProblemDetailsRenderer;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API guests get a 401 problem response, never a redirect to a login page that doesn't exist
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // RFC 9457 problem details for every API error (D2.7)
        $exceptions->render(
            fn (Throwable $exception, Request $request) => app(ProblemDetailsRenderer::class)
                ->render($exception, $request),
        );

        // Domain exceptions are expected outcomes (not found, access denied, ...), not errors worth logging
        $exceptions->dontReport(DomainException::class);
    })
    ->create();
