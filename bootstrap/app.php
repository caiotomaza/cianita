<?php

use App\Console\Commands\CreateUserCommand;
use App\Console\Commands\ManageIdentityCommand;
use App\Console\Commands\ReadinessCommand;
use App\Http\Middleware\LocalSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([CreateUserCommand::class, ManageIdentityCommand::class, ReadinessCommand::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(LocalSecurityHeaders::class);
        // O corpo Markdown é conteúdo, não um campo de texto a normalizar.
        $middleware->trimStrings(except: ['body', 'folder_name']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
