<?php

namespace App\Console\Commands;

use App\Services\MpesaService;
use Illuminate\Console\Command;

class MpesaDiagnoseCommand extends Command
{
    protected $signature = 'mpesa:diagnose';

    protected $description = 'Audit configuration M-Pesa Daraja (Safaricom sandbox/production)';

    public function handle(MpesaService $mpesaService): int
    {
        $this->info('=== Diagnostic M-Pesa Daraja ===');
        $this->line('MPESA_ENV           : '.config('services.mpesa.env'));
        $this->line('MPESA_SHORTCODE     : '.(config('services.mpesa.shortcode') ?: '(vide)'));
        $this->line('MPESA_CONSUMER_KEY  : '.(config('services.mpesa.consumer_key') ? '***' : '(vide)'));
        $this->line('MPESA_PASSKEY       : '.(config('services.mpesa.passkey') ? '***' : '(vide)'));
        $this->line('MPESA_CALLBACK_URL  : '.config('services.mpesa.callback_url'));
        $this->newLine();

        if ($mpesaService->isConfigured()) {
            $this->info('Configuration M-Pesa complète (STK Push possible).');

            return self::SUCCESS;
        }

        $this->error('Configuration M-Pesa incomplète. Renseignez MPESA_* dans .env (Daraja Developer Portal).');

        return self::FAILURE;
    }
}
