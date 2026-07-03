<?php

namespace App\Providers;

use App\Listeners\EnsureDemoUsersAfterMigration;
use App\Services\DemoUserService;
use App\Services\SafeMailService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureApplicationUrl();
        $this->configurePasswordDefaults();
        $this->registerAuthSafeguards();

        Event::forget(Registered::class);

        $this->validateMailConfiguration();

        Event::listen(MessageSent::class, function (MessageSent $event) {
            Log::info('MessageSent — email transmis au transport.', [
                'to' => array_keys($event->message->getTo() ?? []),
                'subject' => $event->message->getSubject(),
            ]);
        });

        Queue::failing(function (JobFailed $event) {
            Log::error('Job de file d\'attente en échec.', [
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'exception' => $event->exception->getMessage(),
            ]);
        });
    }

    private function registerAuthSafeguards(): void
    {
        Event::listen(MigrationsEnded::class, EnsureDemoUsersAfterMigration::class);

        if ($this->app->environment('local')) {
            $this->invalidateLocalPaymentValidationOpcache();
        }

        if ($this->app->environment('local') && file_exists(base_path('bootstrap/cache/config.php'))) {
            Log::warning('Configuration Laravel en cache (bootstrap/cache/config.php). En local, exécutez php artisan config:clear si la connexion échoue.');
        }
    }

    /** Évite que OPcache serve d'anciennes règles max:10 sur le paiement LabPay. */
    private function invalidateLocalPaymentValidationOpcache(): void
    {
        if (! function_exists('opcache_invalidate')) {
            return;
        }

        foreach ([
            app_path('Http/Requests/Client/InitiatePaymentRequest.php'),
            app_path('Rules/LabPayPhoneRule.php'),
            app_path('Services/LabPayPhoneService.php'),
        ] as $file) {
            if (is_file($file)) {
                opcache_invalidate($file, true);
            }
        }
    }

    private function configurePasswordDefaults(): void
    {
        Password::defaults(fn () => Password::min(8));
    }

    /**
     * Génère les URLs à partir de la requête HTTP réelle (Cloudflare Tunnel, IP LAN…)
     * au lieu d'une APP_URL figée qui devient invalide quand le tunnel change.
     */
    private function configureApplicationUrl(): void
    {
        if ($this->app->runningInConsole() || ! $this->app->bound('request')) {
            return;
        }

        /** @var Request $request */
        $request = $this->app->make('request');

        if ($this->isBehindCloudflareTunnel($request)) {
            $scheme = $request->header('X-Forwarded-Proto', 'https') ?: 'https';
            $host = trim(explode(',', (string) $request->header('X-Forwarded-Host', $request->getHost()))[0]);

            if ($host !== '') {
                URL::forceRootUrl(rtrim($scheme.'://'.$host, '/'));
                URL::forceScheme($scheme === 'https' ? 'https' : 'http');
            }

            return;
        }

        if ($request->getHost()) {
            URL::forceRootUrl($request->getSchemeAndHttpHost());
        }
    }

    private function isBehindCloudflareTunnel(Request $request): bool
    {
        return $request->hasHeader('CF-Ray')
            || $request->hasHeader('CF-Connecting-IP')
            || $request->hasHeader('CF-Visitor')
            || str_ends_with($request->getHost(), '.trycloudflare.com');
    }

    private function validateMailConfiguration(): void
    {
        if (! $this->app->runningInConsole() && $this->app->environment('local')) {
            $mailService = app(SafeMailService::class);

            if (! $mailService->isConfigured()) {
                Log::warning('Mail non configuré : les emails ne partiront pas vers Mailtrap.', [
                    'mailer' => config('mail.default'),
                    'hint' => 'Renseignez MAIL_USERNAME et MAIL_PASSWORD dans .env puis php artisan config:clear',
                ]);
            }
        }

        if (config('queue.default') === 'database' && $this->app->environment('local')) {
            Log::warning('QUEUE_CONNECTION=database sans worker actif : les emails resteront bloqués.', [
                'hint' => 'Utilisez QUEUE_CONNECTION=sync en local ou lancez php artisan queue:work',
            ]);
        }
    }
}
