<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfController extends Controller
{
    public function __construct(private PdfService $pdfService) {}

    public function receipt(Payment $payment): StreamedResponse|Response
    {
        $this->authorizePayment($payment);

        if (! $payment->receipt_path) {
            $this->pdfService->generateReceipt($payment);
            $payment->refresh();
        }

        return $this->pdfService->download(
            $payment->receipt_path,
            'recu-'.$payment->reference.'.pdf'
        );
    }

    public function invoice(Reservation $reservation): StreamedResponse|Response
    {
        $this->authorize('view', $reservation);

        $path = $this->pdfService->generateInvoice($reservation);

        return $this->pdfService->download($path, 'facture-'.$reservation->reference.'.pdf');
    }

    public function contract(Contract $contract): StreamedResponse|Response
    {
        $this->authorize('view', $contract->reservation);

        if (! $contract->pdf_path) {
            $path = $this->pdfService->generateContract($contract);
            $contract->update(['pdf_path' => $path]);
        }

        return $this->pdfService->download(
            $contract->pdf_path,
            'contrat-'.$contract->contract_number.'.pdf'
        );
    }

    public function report(): StreamedResponse|Response
    {
        abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isManager(), 403);

        $data = [
            'generated_at' => now()->format('d/m/Y H:i'),
            'total_payments' => Payment::count(),
            'completed_payments' => Payment::where('status', 'completed')->count(),
            'pending_payments' => Payment::where('status', 'pending')->count(),
            'failed_payments' => Payment::where('status', 'failed')->count(),
        ];

        $path = $this->pdfService->generateReport($data, 'Rapport administratif');

        return $this->pdfService->download($path, 'rapport-admin.pdf');
    }

    private function authorizePayment(Payment $payment): void
    {
        $user = auth()->user();

        abort_unless(
            $user && ($payment->user_id === $user->id || $user->isAdmin() || $user->isManager()),
            403
        );
    }
}
