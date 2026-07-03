<?php

namespace App\Listeners;

use App\Events\ContractSigned;
use App\Mail\ContractSignedMail;
use App\Models\Contract;
use App\Notifications\ContractNotification;
use App\Services\ActivityLogService;
use App\Services\SafeMailService;

class HandleContractSigned
{
    public function __construct(
        private ActivityLogService $logService,
        private SafeMailService $mailService
    ) {}

    public function handle(ContractSigned $event): void
    {
        $contract = $event->contract->load(['reservation.client', 'reservation.owner', 'reservation.vehicle']);

        $this->mailService->dispatch(
            new ContractSignedMail($contract),
            $contract->reservation->client->email
        );

        $this->mailService->dispatch(
            new ContractSignedMail($contract),
            $contract->reservation->owner->email
        );

        try {
            $contract->reservation->client->notify(new ContractNotification($contract));
            $contract->reservation->owner->notify(new ContractNotification($contract));
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Notification contrat échouée.', ['error' => $exception->getMessage()]);
        }

        $this->logService->log(
            'contract_signed',
            "Contrat {$contract->contract_number} signé",
            null,
            'info',
            Contract::class,
            $contract->id
        );
    }
}
