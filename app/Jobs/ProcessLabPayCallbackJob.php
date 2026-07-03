<?php

namespace App\Jobs;

use App\Services\LabPayService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessLabPayCallbackJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public array $payload) {}

    public function handle(LabPayService $labPayService): void
    {
        Log::info('Traitement callback LabPay en file.', [
            'reference' => $this->payload['reference'] ?? null,
        ]);

        $labPayService->processWebhookPayload($this->payload);
    }
}
