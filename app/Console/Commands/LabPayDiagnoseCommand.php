<?php

namespace App\Console\Commands;

use App\Services\LabPayService;
use App\Support\LabPayOperator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class LabPayDiagnoseCommand extends Command
{
    protected $signature = 'labpay:diagnose {--ping : Tente une requête HTTP vers l\'API LabPay}';

    protected $description = 'Audit configuration LabPay réelle (Labyrinthe RDC)';

    public function handle(LabPayService $labPayService): int
    {
        if (file_exists(base_path('bootstrap/cache/config.php'))) {
            $this->warn('Config en cache — exécutez : php artisan config:clear');
        }

        $hasKey = $labPayService->hasApiKey();
        $callback = $labPayService->callbackUrl();

        $this->info('=== Diagnostic LabPay (paiement réel) ===');
        $this->line('PAYMENT_DRIVER         : '.config('services.payment.driver'));
        $this->line('Mode                   : '.($hasKey ? 'labpay (API réelle)' : 'NON CONFIGURÉ'));
        $this->newLine();

        $this->line('LABPAY_API_URL         : '.config('services.labpay.api_url'));
        $this->line('LABPAY_API_KEY         : '.($hasKey ? '*** présente' : 'absente'));
        $this->line('LABPAY_VERIFY_SSL      : '.(config('services.labpay.verify_ssl') ? 'true' : 'false'));
        $this->line('LABPAY_MOCK            : '.(config('services.labpay.mock') ? 'true (INTERDIT)' : 'false'));
        $this->line('LABPAY_WEBHOOK_SECRET  : '.(config('services.labpay.webhook_secret') ? '*** présent' : 'absent'));
        $this->line('LABPAY_CALLBACK_URL    : '.(config('services.labpay.callback_url') ?: '(auto: APP_URL/api/labpay/webhook)'));
        $this->line('Callback effectif      : '.$callback);
        $this->line('Numéro test M-Pesa     : '.LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL);
        $this->newLine();

        $errors = [];

        if (config('services.labpay.mock')) {
            $errors[] = 'LABPAY_MOCK=true interdit — mettez LABPAY_MOCK=false.';
        }

        if (! $hasKey) {
            $errors[] = 'LABPAY_API_KEY manquante — aucun push USSD ne sera envoyé.';
            if ($this->envKeyLineLooksBroken()) {
                $errors[] = 'Clé .env illisible (guillemets requis si la clé contient $).';
            }
        }

        if (! str_starts_with($callback, 'https://')) {
            $errors[] = 'Callback non HTTPS — lancez ./scripts/start-cloudflare-tunnel.sh';
        }

        foreach ($errors as $error) {
            $this->error('✗ '.$error);
        }

        if ($hasKey && $this->option('ping')) {
            $this->pingLabPayApi($errors);
        }

        if ($errors !== []) {
            return self::FAILURE;
        }

        $this->info('LabPay prêt pour paiement réel.');

        return self::SUCCESS;
    }

    private function pingLabPayApi(array &$errors): void
    {
        $baseUrl = rtrim((string) config('services.labpay.api_url'), '/');
        $endpoint = str_contains($baseUrl, '/payment') ? $baseUrl.'/mobile' : $baseUrl.'/api/V1/payment/mobile';

        $this->line("Test API → {$endpoint}");

        try {
            $client = Http::timeout(15)->acceptJson();
            if (! config('services.labpay.verify_ssl')) {
                $client = $client->withoutVerifying();
            }

            $response = $client->post($endpoint, [
                'token' => config('services.labpay.api_key'),
                'phone' => LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL,
                'operator' => 'mpesa',
                'amount' => 1,
                'currency' => 'CDF',
                'country' => 'CD',
                'reference' => 'DIAG-'.time(),
                'callback' => app(LabPayService::class)->callbackUrl(),
            ]);

            $body = $response->json() ?? [];
            $this->line('HTTP '.$response->status().' — '.json_encode($body, JSON_UNESCAPED_UNICODE));

            if (in_array($response->status(), [401, 403], true)) {
                $errors[] = 'LABPAY_API_KEY rejetée par l\'API Labyrinthe.';
            }
        } catch (\Throwable $exception) {
            $errors[] = 'API injoignable : '.$exception->getMessage();
        }
    }

    private function envKeyLineLooksBroken(): bool
    {
        $content = @file_get_contents(base_path('.env'));

        return $content && preg_match('/^LABPAY_API_KEY=\s*\$/m', $content);
    }
}
