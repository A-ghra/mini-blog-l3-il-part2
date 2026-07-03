<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Helpers\CurrencyHelper;
use App\Events\PaymentCompleted;
use App\Exceptions\LabPayException;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Intégration directe Safaricom Daraja (STK Push) — fallback si LabPay non configuré.
 */
class MpesaService
{
    public function initiatePayment(
        Reservation $reservation,
        User $user,
        float $amount,
        string $phone,
        string $type = 'deposit',
    ): Payment {
        $this->ensureConfigured();

        $reference = 'MP-'.strtoupper(Str::random(12));
        $normalizedPhone = $this->normalizePhone($phone);
        $currency = CurrencyHelper::CODE;

        $payment = Payment::create([
            'reference' => $reference,
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => $type,
            'status' => PaymentStatus::Pending,
            'payment_method' => 'mpesa',
            'metadata' => [
                'phone' => $normalizedPhone,
                'provider' => 'M-Pesa Daraja',
                'currency' => $currency,
            ],
        ]);

        $transaction = Transaction::create([
            'payment_id' => $payment->id,
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'type' => 'debit',
            'amount' => $amount,
            'currency' => $currency,
            'phone' => $normalizedPhone,
            'provider' => 'M-Pesa',
            'reference' => 'TXN-'.strtoupper(Str::random(12)),
            'status' => TransactionStatus::Pending,
            'metadata' => ['payment_reference' => $reference],
        ]);

        $timestamp = now()->format('YmdHis');
        $password = base64_encode(
            config('services.mpesa.shortcode').config('services.mpesa.passkey').$timestamp
        );

        $payload = [
            'BusinessShortCode' => config('services.mpesa.shortcode'),
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int) ceil($amount),
            'PartyA' => $normalizedPhone,
            'PartyB' => config('services.mpesa.shortcode'),
            'PhoneNumber' => $normalizedPhone,
            'CallBackURL' => $this->resolveCallbackUrl(),
            'AccountReference' => $reference,
            'TransactionDesc' => 'AutoShare caution #'.$reservation->id,
        ];

        Log::info('Requête M-Pesa STK Push.', [
            'payment_reference' => $reference,
            'phone' => $normalizedPhone,
            'amount' => $amount,
        ]);

        try {
            $response = Http::timeout(30)
                ->withToken($this->accessToken())
                ->post($this->baseUrl().'/mpesa/stkpush/v1/processrequest', $payload);

            $data = $response->json() ?? [];

            Log::info('Réponse M-Pesa STK Push.', [
                'payment_reference' => $reference,
                'http_status' => $response->status(),
                'response' => $data,
            ]);

            if ($response->successful() && ($data['ResponseCode'] ?? '') === '0') {
                $checkoutId = $data['CheckoutRequestID'] ?? null;

                $payment->update([
                    'status' => PaymentStatus::Processing,
                    'labpay_reference' => $checkoutId,
                    'metadata' => array_merge($payment->metadata ?? [], [
                        'checkout_request_id' => $checkoutId,
                        'merchant_request_id' => $data['MerchantRequestID'] ?? null,
                    ]),
                ]);

                $transaction->update([
                    'labpay_reference' => $checkoutId,
                    'transaction_labpay_id' => $data['MerchantRequestID'] ?? null,
                    'message' => $data['CustomerMessage'] ?? 'STK Push envoyé',
                    'payload' => $data,
                ]);

                return $payment->fresh(['transactions']);
            }

            $error = $data['errorMessage'] ?? $data['ResponseDescription'] ?? $response->body();
            $this->failPayment($payment, (string) $error, $data);

            throw new LabPayException((string) $error, ['payment_id' => $payment->id]);
        } catch (LabPayException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $this->failPayment($payment, $exception->getMessage());
            throw new LabPayException('Erreur M-Pesa : '.$exception->getMessage(), ['payment_id' => $payment->id], 0, $exception);
        }
    }

    public function processCallback(array $payload): ?Payment
    {
        Log::info('Callback M-Pesa reçu.', ['payload' => $payload]);

        $body = $payload['Body'] ?? $payload;
        $stk = $body['stkCallback'] ?? $body;
        $checkoutId = $stk['CheckoutRequestID'] ?? null;
        $resultCode = (string) ($stk['ResultCode'] ?? '');

        if (! $checkoutId) {
            Log::warning('Callback M-Pesa sans CheckoutRequestID.');

            return null;
        }

        $transaction = Transaction::where('labpay_reference', $checkoutId)->first();
        $payment = $transaction?->payment;

        if (! $payment) {
            Log::warning('Callback M-Pesa : paiement introuvable.', ['checkout_id' => $checkoutId]);

            return null;
        }

        if ($transaction && $transaction->isFinal()) {
            return $payment;
        }

        $transaction?->update(['payload' => array_merge($transaction->payload ?? [], ['callback' => $payload])]);

        if ($resultCode === '0') {
            $items = collect($stk['CallbackMetadata']['Item'] ?? []);
            $receipt = $items->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? null;

            $payment->update([
                'status' => PaymentStatus::Completed,
                'paid_at' => now(),
                'metadata' => array_merge($payment->metadata ?? [], ['mpesa_receipt' => $receipt]),
            ]);

            $payment->transactions()->update([
                'status' => TransactionStatus::Success,
                'message' => $stk['ResultDesc'] ?? 'Paiement confirmé',
            ]);

            event(new PaymentCompleted($payment->fresh()));

            return $payment->fresh();
        }

        return $this->failPayment($payment, $stk['ResultDesc'] ?? 'Paiement M-Pesa échoué', $payload);
    }

    public function isConfigured(): bool
    {
        return ! empty(config('services.mpesa.consumer_key'))
            && ! empty(config('services.mpesa.consumer_secret'))
            && ! empty(config('services.mpesa.shortcode'))
            && ! empty(config('services.mpesa.passkey'));
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new LabPayException(
                'M-Pesa Daraja non configuré. Renseignez MPESA_CONSUMER_KEY, MPESA_CONSUMER_SECRET, MPESA_SHORTCODE et MPESA_PASSKEY dans .env.'
            );
        }

        $callback = $this->resolveCallbackUrl();

        if (! str_starts_with($callback, 'https://')) {
            throw new LabPayException('MPESA_CALLBACK_URL doit être HTTPS (Cloudflare Tunnel).');
        }
    }

    private function accessToken(): string
    {
        return Cache::remember('mpesa_access_token', 3500, function () {
            $response = Http::withBasicAuth(
                config('services.mpesa.consumer_key'),
                config('services.mpesa.consumer_secret')
            )->get($this->baseUrl().'/oauth/v1/generate', [
                'grant_type' => 'client_credentials',
            ]);

            if (! $response->successful()) {
                throw new LabPayException('Impossible d\'obtenir le token OAuth M-Pesa : '.$response->body());
            }

            return (string) ($response->json('access_token') ?? '');
        });
    }

    private function baseUrl(): string
    {
        return config('services.mpesa.env') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    private function resolveCallbackUrl(): string
    {
        return (string) (config('services.mpesa.callback_url')
            ?: rtrim((string) config('app.url'), '/').'/payment/mpesa/callback');
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '254'.substr($digits, 1);
        }

        if (str_starts_with($digits, '243') && strlen($digits) === 12) {
            $digits = '254'.substr($digits, 3);
        }

        return $digits;
    }

    private function failPayment(Payment $payment, string $reason, ?array $payload = null): Payment
    {
        if ($payment->status === PaymentStatus::Completed) {
            return $payment;
        }

        $payment->update([
            'status' => PaymentStatus::Failed,
            'metadata' => array_merge($payment->metadata ?? [], ['failure_reason' => $reason]),
        ]);

        $payment->transactions()->update([
            'status' => TransactionStatus::Failed,
            'message' => $reason,
            'payload' => $payload,
        ]);

        Log::warning('Paiement M-Pesa échoué.', ['reference' => $payment->reference, 'reason' => $reason]);

        return $payment->fresh();
    }
}
