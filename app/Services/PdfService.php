<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Payment;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfService
{
    public function generateContract(Contract $contract): string
    {
        $contract->load(['reservation.vehicle.brand', 'reservation.client', 'reservation.owner']);

        return $this->storePdf('pdf.contract', compact('contract'), 'contracts/pdf', $contract->contract_number);
    }

    public function generateReceipt(Payment $payment): string
    {
        $payment->load(['user', 'reservation.vehicle']);

        $path = $this->storePdf('pdf.receipt', compact('payment'), 'receipts', $payment->reference);
        $payment->update(['receipt_path' => $path]);

        return $path;
    }

    public function generateInvoice(Reservation $reservation): string
    {
        $reservation->load(['vehicle', 'client', 'owner', 'payments']);

        return $this->storePdf('pdf.invoice', compact('reservation'), 'invoices', 'INV-'.$reservation->reference);
    }

    public function generateReport(array $data, string $title): string
    {
        return $this->storePdf('pdf.report', compact('data', 'title'), 'reports', Str::slug($title));
    }

    public function generateAttestation(Reservation $reservation, string $title = 'Attestation'): string
    {
        $reservation->load(['vehicle', 'client', 'owner', 'contract']);

        return $this->storePdf('pdf.contract', [
            'contract' => $reservation->contract,
            'title' => $title,
        ], 'attestations', $reservation->reference);
    }

    public function download(string $path, ?string $downloadName = null): StreamedResponse|Response
    {
        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'Document introuvable.');
        }

        $filename = $downloadName ?? basename($path);

        return Storage::disk('public')->download($path, $filename);
    }

    public function inline(string $path): Response
    {
        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'Document introuvable.');
        }

        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
        ]);
    }

    protected function storePdf(string $view, array $data, string $directory, ?string $basename = null): string
    {
        $filename = Str::uuid()->toString().'-'.now()->format('YmdHis').'.pdf';

        if ($basename) {
            $filename = Str::slug($basename).'-'.$filename;
        }

        $path = trim($directory, '/').'/'.$filename;
        $pdf = Pdf::loadView($view, $data);
        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }
}
