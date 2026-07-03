<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyLabPayWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('services.labpay.webhook_secret');

        if (empty($secret)) {
            if (app()->environment('local', 'testing')) {
                Log::info('Webhook LabPay accepté (secret absent, environnement dev).', ['ip' => $request->ip()]);

                return $next($request);
            }

            Log::warning('Webhook LabPay rejeté : LABPAY_WEBHOOK_SECRET requis en production.', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Non autorisé'], 401);
        }

        $signature = $request->header('X-Labpay-Signature')
            ?? $request->header('X-Labyrinthe-Signature');

        $token = $request->input('token');
        $expectedKey = config('services.labpay.api_key');

        if ($expectedKey && $token && hash_equals((string) $expectedKey, (string) $token)) {
            return $next($request);
        }

        $payload = $request->getContent();

        if ($signature && hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            return $next($request);
        }

        Log::warning('Webhook LabPay rejeté : signature ou clé invalide.', [
            'ip' => $request->ip(),
        ]);

        return response()->json(['message' => 'Non autorisé'], 401);
    }
}
