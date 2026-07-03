<?php

namespace App\Services;

use App\Helpers\CurrencyHelper;
use App\Models\Contract;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ContractService
{
    public function __construct(private PdfService $pdfService) {}

    public function generate(Reservation $reservation): Contract
    {
        $reservation->load(['vehicle.brand', 'vehicle.category', 'client', 'owner', 'contract']);

        if ($reservation->contract) {
            return $reservation->contract;
        }

        $contractNumber = 'CTR-'.date('Y').'-'.str_pad((string) $reservation->id, 6, '0', STR_PAD_LEFT);

        $content = $this->buildContent($reservation);

        $contract = Contract::create([
            'contract_number' => $contractNumber,
            'reservation_id' => $reservation->id,
            'content' => $content,
            'terms' => $this->defaultTerms(),
            'status' => 'pending_signatures',
        ]);

        $qrPath = 'contracts/qr/'.$contractNumber.'.svg';
        Storage::disk('public')->put(
            $qrPath,
            QrCode::format('svg')->size(200)->generate(route('contracts.verify', $contract->id))
        );

        $contract->update(['qr_code_path' => $qrPath]);

        $pdfPath = $this->pdfService->generateContract($contract);
        $contract->update(['pdf_path' => $pdfPath]);

        return $contract->fresh();
    }

    public function sign(Contract $contract, User $signer, string $signature, string $role): Contract
    {
        if ($role === 'owner') {
            $contract->update([
                'owner_signature' => $signature,
                'signed_at_owner' => now(),
            ]);
        } else {
            $contract->update([
                'client_signature' => $signature,
                'signed_at_client' => now(),
            ]);
        }

        if ($contract->fresh()->isFullySigned()) {
            $contract->update(['status' => 'signed']);
            $pdfPath = $this->pdfService->generateContract($contract->fresh());
            $contract->update(['pdf_path' => $pdfPath]);
        }

        return $contract->fresh();
    }

    private function buildContent(Reservation $reservation): string
    {
        $v = $reservation->vehicle;

        return implode("\n", [
            "CONTRAT DE LOCATION DE VÉHICULE",
            "Référence: {$reservation->reference}",
            "",
            "PROPRIÉTAIRE: {$reservation->owner->name} ({$reservation->owner->email})",
            "LOCATAIRE: {$reservation->client->name} ({$reservation->client->email})",
            "",
            "VÉHICULE: {$v->title} - {$v->brand->name} {$v->model} ({$v->plate_number})",
            "PÉRIODE: du {$reservation->start_date->format('d/m/Y')} au {$reservation->end_date->format('d/m/Y')}",
            "DURÉE: {$reservation->days} jour(s)",
            "TARIF JOURNALIER: ".CurrencyHelper::format($reservation->daily_rate),
            "MONTANT TOTAL: ".CurrencyHelper::format($reservation->total_amount),
            "CAUTION: ".CurrencyHelper::format($reservation->deposit_amount),
        ]);
    }

    private function defaultTerms(): string
    {
        return 'Le locataire s\'engage à restituer le véhicule dans l\'état initial. '
            .'La caution sera restituée après inspection. Tout dommage sera déduit de la caution. '
            .'Le véhicule ne doit pas être utilisé à des fins illégales.';
    }
}
