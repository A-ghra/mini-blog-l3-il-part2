<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Jobs\ProcessLabPayCallbackJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LabPayCallbackController extends Controller
{
    use ApiResponse;

    /**
     * Webhook LabPay / Labyrinthe — confirmation asynchrone du paiement mobile.
     * Répond immédiatement 200 ; traitement métier en file d'attente.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('Webhook LabPay reçu sur /api/labpay/webhook.', [
            'reference' => $payload['reference'] ?? null,
            'order_number' => $payload['orderNumber'] ?? null,
            'operator' => $payload['operator'] ?? data_get($payload, 'results.details.provider.name'),
            'ip' => $request->ip(),
            'payload' => $payload,
        ]);

        ProcessLabPayCallbackJob::dispatch($payload);

        return response()->json(['received' => true], 200);
    }
}
