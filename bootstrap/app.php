<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\VerifyRoutingApiKey;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->prependToPriorityList(
            ThrottleRequests::class,
            VerifyRoutingApiKey::class,
        );

        $middleware->alias([
            'platform.admin' => EnsurePlatformAdmin::class,
            'module' => EnsureModuleEnabled::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('complyn:remind')->dailyAt('07:00');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
