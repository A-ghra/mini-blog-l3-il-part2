<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Exceptions\LabPayException;
use App\Http\Requests\Client\InitiatePaymentRequest;
use App\Http\Requests\LabPayCallbackRequest;
use App\Jobs\ProcessLabPayCallbackJob;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Services\LabPayService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentGatewayService $paymentGateway,
        private LabPayService $labPayService,
    ) {}

    public function initiate(InitiatePaymentRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('view', $reservation);

        $validated = $request->validated();
        $amount = (float) $validated['amount'];

        if (! $reservation->canPayAmount($amount)) {
            return back()->withErrors([
                'amount' => $reservation->amountExceedsDepositMessage(),
            ])->withInput();
        }

        try {
            $payment = $this->paymentGateway->initiatePayment(
                $reservation,
                auth()->user(),
                $amount,
                $validated['phone'],
                'deposit',
                $validated['provider']
            );
        } catch (LabPayException $exception) {
            Log::warning('Échec initiation paiement LabPay.', [
                'reservation_id' => $reservation->id,
                'phone' => $validated['phone'],
                'provider' => $validated['provider'],
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'phone' => $exception->getMessage(),
            ])->withInput();
        }

        if ($payment->status === PaymentStatus::Failed) {
            return back()->withErrors([
                'phone' => $payment->metadata['failure_reason'] ?? 'Le paiement a échoué. Veuillez réessayer.',
            ])->withInput();
        }

        if ($payment->status === PaymentStatus::Completed) {
            return redirect()->route('client.reservations.show', $reservation)
                ->with('success', 'Paiement effectué avec succès.');
        }

        return redirect()->route('client.payment', $reservation)
            ->with('success', 'Paiement envoyé sur votre téléphone. Validez le push USSD avec votre code PIN.');
    }

    public function checkout(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['vehicle.brand', 'vehicle.category', 'payments']);

        return view('client.checkout', compact('reservation'));
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['payments.transactions', 'vehicle.brand']);

        $latestPayment = $reservation->payments()->latest()->first();

        $pendingPayment = $latestPayment && in_array($latestPayment->status, [PaymentStatus::Pending, PaymentStatus::Processing], true)
            ? $latestPayment
            : null;

        $failedPayment = $latestPayment && $latestPayment->status === PaymentStatus::Failed
            ? $latestPayment
            : null;

        $transaction = ($pendingPayment ?? $failedPayment)?->transactions()->latest()->first();

        return view('client.reservations.payment', compact('reservation', 'pendingPayment', 'failedPayment', 'transaction'));
    }

    public function status(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        $transaction = $this->paymentGateway->syncTransactionStatus($transaction);
        $payment = $transaction->payment;

        return response()->json([
            'status' => $transaction->status->value,
            'payment_status' => $payment?->status->value,
            'reference' => $transaction->reference,
            'labpay_reference' => $transaction->labpay_reference,
            'message' => $transaction->message,
            'currency' => \App\Helpers\CurrencyHelper::CODE,
            'amount_formatted' => format_cdf($transaction->amount),
            'receipt_url' => $payment?->receipt_path && $transaction->status->value === 'success'
                ? route('pdf.receipt', $payment)
                : null,
        ]);
    }

    public function reservationStatus(Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        $payment = $reservation->payments()->latest()->first();

        if (! $payment) {
            return response()->json(['status' => 'none']);
        }

        $transaction = $payment->transactions()->latest()->first();

        if ($transaction) {
            $transaction = $this->paymentGateway->syncTransactionStatus($transaction);
        }

        return response()->json([
            'status' => $payment->status->value,
            'transaction_status' => $transaction?->status->value,
            'reference' => $payment->reference,
            'labpay_reference' => $payment->labpay_reference ?? $transaction?->labpay_reference,
            'message' => $transaction?->message,
            'currency' => \App\Helpers\CurrencyHelper::CODE,
            'amount_formatted' => $transaction ? format_cdf($transaction->amount) : format_cdf($payment->amount),
            'receipt_url' => $payment->receipt_path
                ? route('pdf.receipt', $payment)
                : null,
        ]);
    }

    public function callback(LabPayCallbackRequest $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('Callback LabPay reçu sur /payment/callback.', [
            'reference' => $payload['reference'] ?? null,
            'order_number' => $payload['orderNumber'] ?? null,
            'operator' => $payload['operator'] ?? data_get($payload, 'results.details.provider.name'),
            'ip' => $request->ip(),
        ]);

        ProcessLabPayCallbackJob::dispatch($payload);

        return response()->json(['received' => true], 200);
    }

    public function history(Request $request): View
    {
        $query = auth()->user()->transactions()->with(['payment', 'reservation.vehicle']);

        if ($status = $request->query('status')) {
            if (in_array($status, ['pending', 'success', 'failed', 'cancelled'], true)) {
                $query->where('status', $status);
            }
        }

        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('labpay_reference', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('payment', fn ($p) => $p->where('reference', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'pending' => auth()->user()->transactions()->where('status', 'pending')->count(),
            'success' => auth()->user()->transactions()->where('status', 'success')->count(),
            'failed' => auth()->user()->transactions()->where('status', 'failed')->count(),
            'cancelled' => auth()->user()->transactions()->where('status', 'cancelled')->count(),
        ];

        return view('client.transactions.index', compact('transactions', 'stats'));
    }
}
