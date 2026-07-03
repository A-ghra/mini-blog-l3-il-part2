<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TunnelDiagnoseCommand extends Command
{
    protected $signature = 'tunnel:diagnose {url? : URL publique trycloudflare.com à tester}';

    protected $description = 'Diagnostique Laravel local + Cloudflare Tunnel (APP_URL, LabPay, accessibilité)';

    public function handle(): int
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $tunnelUrl = $this->argument('url') ?? $appUrl;
        $localPort = parse_url($appUrl, PHP_URL_PORT) ?: 8000;

        $this->info('=== Diagnostic Cloudflare Tunnel — AutoShare ===');
        $this->line('APP_URL (config)     : '.$appUrl);
        $this->line('Callback LabPay       : '.app(\App\Services\LabPayService::class)->callbackUrl());
        $this->line('SANCTUM (extrait)    : '.implode(',', array_slice(config('sanctum.stateful'), 0, 5)).'…');
        $this->newLine();

        $localOk = $this->probe('http://127.0.0.1:'.$localPort.'/up', 'Local 127.0.0.1');
        $localhostOk = $this->probe('http://localhost:'.$localPort.'/up', 'Local localhost');

        if (! str_contains($tunnelUrl, 'trycloudflare.com') && ! $this->argument('url')) {
            $this->warn('APP_URL ne pointe pas vers trycloudflare.com.');
            $this->warn('Lancez cloudflared puis : bash scripts/start-cloudflare-tunnel.sh');
        }

        $tunnelOk = $this->probe(rtrim($tunnelUrl, '/').'/up', 'Tunnel public');

        if ($appUrl !== rtrim($tunnelUrl, '/') && str_contains($tunnelUrl, 'trycloudflare.com')) {
            $this->warn('APP_URL (.env) ≠ URL testée. Mettez à jour .env ou relancez scripts/start-cloudflare-tunnel.sh');
        }

        $this->newLine();

        if ($localOk && $tunnelOk) {
            $this->info('Résultat : application accessible en local et via le tunnel.');

            return self::SUCCESS;
        }

        if ($localOk && ! $tunnelOk) {
            $this->error('Laravel répond en local mais le tunnel est inaccessible.');
            $this->line('→ Vérifiez que cloudflared tourne : cloudflared tunnel --url http://127.0.0.1:'.$localPort);
            $this->line('→ Consultez storage/logs/cloudflared.log');
        }

        if (! $localOk) {
            $this->error('Laravel ne répond pas en local. Démarrez : php artisan serve --host=0.0.0.0 --port='.$localPort);
        }

        return self::FAILURE;
    }

    private function probe(string $url, string $label): bool
    {
        try {
            $response = Http::timeout(15)->get($url);

            if ($response->successful()) {
                $this->info("✓ {$label} : HTTP {$response->status()} — {$url}");

                return true;
            }

            $this->error("✗ {$label} : HTTP {$response->status()} — {$url}");

            return false;
        } catch (\Throwable $exception) {
            $this->error("✗ {$label} : {$exception->getMessage()} — {$url}");

            return false;
        }
    }
}
