<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Events\PaymentCompleted;
use App\Exceptions\LabPayException;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Support\LabPayOperator;
use App\Services\LabPayPhoneService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LabPayService
{
    /**
     * Initie un paiement mobile via l'API LabPay (Labyrinthe RDC).
     *
     * @throws LabPayException
     */
    public function initiatePayment(
        Reservation $reservation,
        User $user,
        float $amount,
        string $phone,
        string $type = 'deposit',
        ?string $provider = null
    ): Payment {
        $existingPending = Payment::where('reservation_id', $reservation->id)
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Processing])
            ->latest()
            ->first();

        if ($existingPending) {
            $canReuse = $existingPending->status === PaymentStatus::Processing
                || ($existingPending->labpay_reference && in_array($existingPending->status, [PaymentStatus::Pending, PaymentStatus::Processing], true));

            if ($canReuse) {
                Log::info('Paiement en cours réutilisé.', ['reference' => $existingPending->reference]);

                return $existingPending;
            }

            Log::warning('Ancien paiement bloqué ignoré — nouvelle tentative.', [
                'reference' => $existingPending->reference,
                'status' => $existingPending->status->value,
                'labpay_reference' => $existingPending->labpay_reference,
            ]);

            $this->failPayment(
                $existingPending,
                'Paiement remplacé : aucun push USSD n\'avait été initié (clé API ou tunnel).'
            );
        }

        if ($type === 'deposit' && Payment::where('reservation_id', $reservation->id)
            ->where('type', 'deposit')
            ->where('status', PaymentStatus::Completed)
            ->exists()) {
            Log::warning('Tentative de double paiement de caution.', ['reservation_id' => $reservation->id]);

            $completed = Payment::where('reservation_id', $reservation->id)
                ->where('type', 'deposit')
                ->where('status', PaymentStatus::Completed)
                ->latest()
                ->first();

            if ($completed) {
                return $completed;
            }
        }

        $phoneResult = LabPayPhoneService::validateOrFail($phone, $provider);

        $this->ensureConfigured();

        $normalizedPhone = $phoneResult['phone'];
        $apiPhone = LabPayPhoneService::toLabPayApiFormat($normalizedPhone);
        $operator = $phoneResult['operator'];
        $providerLabel = LabPayPhoneService::label($operator);
        $currency = (string) config('services.labpay.currency', 'CDF');

        $reference = 'LP-'.strtoupper(Str::random(12));

        $payment = Payment::create([
            'reference' => $reference,
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => $type,
            'status' => PaymentStatus::Pending,
            'payment_method' => 'labpay',
            'labpay_reference' => null,
            'metadata' => [
                'phone' => $normalizedPhone,
                'provider' => $providerLabel,
                'operator' => $operator,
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
            'provider' => $operator,
            'reference' => 'TXN-'.strtoupper(Str::random(12)),
            'status' => TransactionStatus::Pending,
            'metadata' => ['payment_reference' => $reference, 'operator_label' => $providerLabel],
        ]);

        Log::info('Paiement LabPay initié.', [
            'payment_reference' => $reference,
            'transaction_id' => $transaction->id,
            'amount' => $amount,
            'phone' => $normalizedPhone,
            'provider' => $providerLabel,
        ]);

        $apiKey = (string) config('services.labpay.api_key');

        $requestBody = [
            'token' => $apiKey,
            'phone' => $apiPhone,
            'operator' => $operator,
            'amount' => $amount,
            'currency' => $currency,
            'country' => 'CD',
            'reference' => $payment->reference,
            'callback' => $this->resolveCallbackUrl(),
        ];

        Log::info('Requête LabPay envoyée.', [
            'endpoint' => $this->paymentEndpoint('/mobile'),
            'payment_reference' => $reference,
            'body' => array_merge($requestBody, ['token' => '[REDACTED]']),
            'phone_e164' => $normalizedPhone,
        ]);

        try {
            $response = $this->httpClient()->post($this->paymentEndpoint('/mobile'), $requestBody);
            $data = $response->json() ?? [];

            Log::info('Réponse LabPay reçue.', [
                'payment_reference' => $reference,
                'http_status' => $response->status(),
                'response' => $data,
            ]);

            if ($response->successful() && ($data['success'] ?? false)) {
                $labpayReference = $data['reference'] ?? $data['orderNumber'] ?? null;
                $orderNumber = $data['orderNumber'] ?? null;
                $apiProvider = data_get($data, 'results.details.provider.name', $providerLabel);
                $apiMessage = $data['message'] ?? 'Transaction initiée';

                $payment->update([
                    'status' => PaymentStatus::Processing,
                    'labpay_reference' => $labpayReference,
                    'metadata' => array_merge($payment->metadata ?? [], [
                        'order_number' => $orderNumber,
                        'api_message' => $apiMessage,
                        'provider' => $apiProvider,
                    ]),
                ]);

                $transaction->update([
                    'transaction_labpay_id' => $orderNumber,
                    'labpay_reference' => $labpayReference,
                    'provider' => $operator,
                    'message' => $apiMessage,
                    'payload' => $data,
                    'metadata' => array_merge($transaction->metadata ?? [], [
                        'labpay_reference' => $labpayReference,
                    ]),
                ]);

                Log::info('Push USSD LabPay envoyé.', [
                    'payment_reference' => $reference,
                    'labpay_reference' => $labpayReference,
                ]);

                return $payment->fresh(['transactions']);
            }

            $errors = $data['errors'] ?? $data['message'] ?? $response->body();
            $errorMessage = is_array($errors) ? implode(' ', $errors) : (string) $errors;
            $errorMessage = $this->mapApiErrorMessage($errorMessage);

            Log::error('API LabPay a rejeté la requête.', [
                'payment_reference' => $reference,
                'http_status' => $response->status(),
                'errors' => $errors,
            ]);

            $this->failPayment($payment, $errorMessage, $data);

            throw new LabPayException($errorMessage, ['payment_id' => $payment->id]);
        } catch (LabPayException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Erreur HTTP LabPay.', [
                'payment_reference' => $reference,
                'error' => $exception->getMessage(),
            ]);

            $this->failPayment($payment, $exception->getMessage());

            throw new LabPayException(
                'Impossible de contacter LabPay : '.$exception->getMessage(),
                ['payment_id' => $payment->id],
                0,
                $exception
            );
        }
    }

    /**
     * Traite le callback asynchrone LabPay (Labyrinthe RDC).
     * Idempotent : les callbacks dupliqués sur une transaction finalisée sont ignorés.
     */
    public function processWebhookPayload(array $payload): ?Payment
    {
        Log::info('Traitement callback LabPay.', [
            'reference' => $payload['reference'] ?? null,
            'order_number' => $payload['orderNumber'] ?? null,
        ]);

        $labpayReference = $payload['reference']
            ?? $payload['labpay_reference']
            ?? data_get($payload, 'results.details.reference');

        $orderNumber = $payload['orderNumber'] ?? $payload['order_number'] ?? null;

        $transaction = null;

        if ($labpayReference) {
            $transaction = Transaction::where('labpay_reference', $labpayReference)->first();
        }

        if (! $transaction && $orderNumber) {
            $transaction = Transaction::where('transaction_labpay_id', $orderNumber)->first();
        }

        $payment = $transaction?->payment;

        if (! $payment && $labpayReference) {
            $payment = Payment::where('labpay_reference', $labpayReference)->first();
            $transaction = $payment?->transactions()->latest()->first();
        }

        if (! $payment && $orderNumber) {
            $payment = Payment::where('reference', $orderNumber)->first();
            $transaction = $payment?->transactions()->latest()->first();
        }

        if (! $payment) {
            Log::warning('Callback LabPay : paiement introuvable.', [
                'reference' => $labpayReference,
                'order_number' => $orderNumber,
            ]);

            return null;
        }

        if ($transaction && $transaction->isFinal()) {
            Log::info('Callback LabPay dupliqué ignoré.', [
                'transaction_id' => $transaction->id,
                'status' => $transaction->status->value,
            ]);

            return $payment;
        }

        $statusCode = data_get($payload, 'results.status.code')
            ?? data_get($payload, 'status_code');
        $legacyStatus = $payload['status'] ?? null;
        $message = $payload['message'] ?? data_get($payload, 'results.status.description');

        if ($transaction) {
            $transaction->update([
                'payload' => array_merge($transaction->payload ?? [], ['callback' => $payload]),
                'message' => $message ?? $transaction->message,
                'labpay_reference' => $labpayReference ?? $transaction->labpay_reference,
                'transaction_labpay_id' => $orderNumber ?? $transaction->transaction_labpay_id,
                'provider' => data_get($payload, 'results.details.provider.name') ?? $transaction->provider,
            ]);
        }

        if ($this->isSuccessStatus($statusCode, $legacyStatus)) {
            if (in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Processing], true)) {
                $payment = $this->confirmPayment($payment, $message);
                event(new PaymentCompleted($payment));
            }

            return $payment;
        }

        if ($this->isCancelledStatus($statusCode, $legacyStatus)) {
            return $this->cancelPayment($payment, $message ?? 'Paiement annulé', $payload);
        }

        if ($this->isFailedStatus($statusCode, $legacyStatus)) {
            return $this->failPayment(
                $payment,
                $message ?? 'Paiement refusé',
                $payload
            );
        }

        Log::info('Callback LabPay ignoré (statut intermédiaire).', [
            'payment_reference' => $payment->reference,
            'status_code' => $statusCode,
        ]);

        return $payment;
    }

    public function syncTransactionStatus(Transaction $transaction): Transaction
    {
        $transaction->refresh();

        if ($transaction->isFinal()) {
            return $transaction;
        }

        Log::info('Consultation statut transaction LabPay (état local).', [
            'transaction_id' => $transaction->id,
            'labpay_reference' => $transaction->labpay_reference,
            'status' => $transaction->status->value,
        ]);

        return $transaction;
    }

    public function confirmPayment(Payment $payment, ?string $message = null): Payment
    {
        if ($payment->status === PaymentStatus::Completed) {
            return $payment;
        }

        $payment->update([
            'status' => PaymentStatus::Completed,
            'paid_at' => now(),
        ]);

        $payment->transactions()->update([
            'status' => TransactionStatus::Success,
            'message' => $message,
        ]);

        Log::info('Paiement confirmé.', ['payment_reference' => $payment->reference]);

        return $payment->fresh();
    }

    public function failPayment(Payment $payment, string $reason, ?array $payload = null): Payment
    {
        if ($payment->status === PaymentStatus::Completed) {
            return $payment;
        }

        $payment->update([
            'status' => PaymentStatus::Failed,
            'metadata' => array_merge($payment->metadata ?? [], [
                'failure_reason' => $reason,
                'failed_at' => now()->toIso8601String(),
            ]),
        ]);

        $payment->transactions()->update([
            'status' => TransactionStatus::Failed,
            'message' => $reason,
            'payload' => $payload
                ? array_merge($payment->transactions()->first()?->payload ?? [], ['failure' => $payload])
                : $payment->transactions()->first()?->payload,
        ]);

        Log::warning('Paiement échoué.', [
            'payment_reference' => $payment->reference,
            'reason' => $reason,
        ]);

        return $payment->fresh();
    }

    public function cancelPayment(Payment $payment, string $reason, ?array $payload = null): Payment
    {
        if ($payment->status === PaymentStatus::Completed) {
            return $payment;
        }

        $payment->update([
            'status' => PaymentStatus::Failed,
            'metadata' => array_merge($payment->metadata ?? [], [
                'cancelled_reason' => $reason,
                'cancelled_at' => now()->toIso8601String(),
            ]),
        ]);

        $payment->transactions()->update([
            'status' => TransactionStatus::Cancelled,
            'message' => $reason,
            'payload' => $payload
                ? array_merge($payment->transactions()->first()?->payload ?? [], ['cancelled' => $payload])
                : $payment->transactions()->first()?->payload,
        ]);

        Log::warning('Paiement annulé.', [
            'payment_reference' => $payment->reference,
            'reason' => $reason,
        ]);

        return $payment->fresh();
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = config('services.labpay.webhook_secret');

        if (empty($secret)) {
            return app()->environment('local', 'testing');
        }

        if (empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    public function hasApiKey(): bool
    {
        $key = config('services.labpay.api_key');

        return is_string($key) && trim($key) !== '';
    }

    public function callbackUrl(): string
    {
        return $this->resolveCallbackUrl();
    }

    private function ensureConfigured(): void
    {
        if (config('services.labpay.mock')) {
            throw new LabPayException(
                'LABPAY_MOCK doit être false — seul le paiement réel LabPay est autorisé.'
            );
        }

        if (! $this->hasApiKey()) {
            throw new LabPayException(
                'LABPAY_API_KEY manquant ou illisible dans .env. '
                .'Collez le token API Labyrinthe RDC entre guillemets : LABPAY_API_KEY="votre_token". '
                .'Un mot de passe Laravel (hash $2y$...) ne fonctionne pas.'
            );
        }

        $callbackUrl = $this->resolveCallbackUrl();

        if (empty($callbackUrl)) {
            throw new LabPayException('URL de callback LabPay manquante. Lancez ./scripts/start-cloudflare-tunnel.sh');
        }

        if (! str_starts_with($callbackUrl, 'https://')) {
            throw new LabPayException(
                'Le callback LabPay doit être HTTPS. Lancez ./scripts/start-cloudflare-tunnel.sh puis php artisan config:clear. Actuel : '.$callbackUrl
            );
        }
    }

    private function resolveCallbackUrl(): string
    {
        $configured = config('services.labpay.callback_url');

        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        if (! app()->runningInConsole()) {
            try {
                return route('labpay.webhook', [], true);
            } catch (\Throwable) {
                // route indisponible hors contexte HTTP
            }
        }

        return rtrim((string) config('app.url'), '/').'/api/labpay/webhook';
    }

    private function httpClient(): PendingRequest
    {
        $client = Http::timeout(30)
            ->acceptJson()
            ->asJson();

        if (! config('services.labpay.verify_ssl')) {
            $client = $client->withoutVerifying();
        }

        $apiKey = config('services.labpay.api_key');

        if ($apiKey) {
            $client = $client->withToken((string) $apiKey);
        }

        return $client;
    }

    private function paymentEndpoint(string $path): string
    {
        $base = rtrim((string) config('services.labpay.api_url'), '/');

        if (! str_contains($base, '/payment')) {
            $base .= '/api/V1/payment';
        }

        return $base.$path;
    }

    private function isSuccessStatus(mixed $statusCode, ?string $legacyStatus): bool
    {
        if (in_array((string) $statusCode, ['2', '200'], true)) {
            return true;
        }

        return in_array($legacyStatus, ['success', 'completed', 'done'], true);
    }

    private function isFailedStatus(mixed $statusCode, ?string $legacyStatus): bool
    {
        if (in_array((string) $statusCode, ['3'], true)) {
            return true;
        }

        return in_array($legacyStatus, ['failed', 'failure'], true);
    }

    private function isCancelledStatus(mixed $statusCode, ?string $legacyStatus): bool
    {
        if (in_array((string) $statusCode, ['4'], true)) {
            return true;
        }

        return in_array($legacyStatus, ['cancelled', 'canceled'], true);
    }

    private function mapApiErrorMessage(string $message): string
    {
        if (str_contains($message, 'must not be greater than 10 characters')) {
            return 'LabPay exige un numéro local à 10 chiffres (ex: 0814680761).';
        }

        return $message;
    }
}
