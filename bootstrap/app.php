<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        \App\Console\Commands\StorageLinkCommand::class,
        \App\Console\Commands\AppInstallCommand::class,
        \App\Console\Commands\MailTestCommand::class,
        \App\Console\Commands\AuthDiagnosticCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'account.active' => \App\Http\Middleware\CheckAccountActive::class,
            'rate.limited' => \App\Http\Middleware\RateLimited::class,
            'labpay.webhook' => \App\Http\Middleware\VerifyLabPayWebhook::class,
        ]);

        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'api/labpay/webhook',
            'api/v1/labpay/callback',
            'payment/callback',
        ]);

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\CheckAccountActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Database\QueryException $e, \Illuminate\Http\Request $request) {
            $previous = $e->getPrevious();
            $connectionErrors = ['2002', '2003', '1045', '1049', 'HY000'];
            $isConnectionFailure = $previous instanceof \PDOException
                && (in_array((string) $previous->getCode(), $connectionErrors, true)
                    || str_contains($e->getMessage(), 'Connection refused')
                    || str_contains($e->getMessage(), 'No connection could be made'));

            if (! $isConnectionFailure) {
                return null;
            }

            \Illuminate\Support\Facades\Log::error('Connexion base de données impossible', [
                'message' => $e->getMessage(),
                'host' => config('database.connections.'.config('database.default').'.host'),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Service temporairement indisponible. La base de données n\'est pas accessible.',
                ], 503);
            }

            return response()->view('errors.database', [], 503);
        });
    })->create();
