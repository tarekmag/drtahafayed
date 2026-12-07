<?php

use App\Enums\DeskLanding;
use App\Http\Middleware\EnsureBackendAccess;
use App\Http\Middleware\PreventSearchIndexing;
use App\Http\Middleware\RecordPageView;
use App\Http\Middleware\RedirectToCanonicalUrl;
use App\Http\Middleware\SetLocale;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RedirectToCanonicalUrl::class);

        $middleware->alias([
            'set-locale' => SetLocale::class,
            'record-page-view' => RecordPageView::class,
            'noindex' => PreventSearchIndexing::class,
            'backend.access' => EnsureBackendAccess::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('desk', 'desk/*')) {
                return route('desk.login');
            }

            return route('backend.login');
        });

        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->is('desk', 'desk/*')) {
                return route(DeskLanding::for($request->user())->routeName());
            }

            return '/backend';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
