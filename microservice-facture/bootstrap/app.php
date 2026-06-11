<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Services\EurekaService;
use Illuminate\Support\Facades\Log;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();

/*
|--------------------------------------------------------------------------
| Eureka Registration (Laravel 11)
|--------------------------------------------------------------------------
*/
try {
    EurekaService::register();

    // Heartbeat every 30s (Docker safe)
    if (function_exists('pcntl_alarm')) {
        pcntl_async_signals(true);
        pcntl_signal(SIGALRM, function () {
            EurekaService::heartbeat();
            pcntl_alarm(30);
        });
        pcntl_alarm(30);
    }

    Log::info('✅ FACTURE-SERVICE enregistré dans Eureka');
} catch (\Throwable $e) {
    Log::error('❌ Eureka error: ' . $e->getMessage());
}

return $app;
