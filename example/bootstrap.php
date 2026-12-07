<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use SynchoraHealth\Immunization\RevisionConflict;

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/StaffAccess.php';

return Application::configure(basePath: __DIR__)
    ->withRouting(api: __DIR__ . '/routes.php', apiPrefix: '')
    ->withMiddleware(function (Middleware $middleware) {
        // Only the scoped bearer-token middleware is attached to registry routes.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->dontReport([DomainException::class]);
        $exceptions->render(fn (RevisionConflict $e) => response()->json(['message' => $e->getMessage()], 409));
        $exceptions->render(fn (DomainException $e) => response()->json(['message' => $e->getMessage()], 422));
    })
    ->create();
