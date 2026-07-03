<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\LabPayException;
use App\Http\Controllers\Controller;
use App\Services\LabPayPhoneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ValidatePaymentPhoneController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $result = LabPayPhoneService::validateOrFail(
                (string) $request->input('phone', ''),
                $request->input('provider')
            );

            return response()->json([
                'valid' => true,
                'normalized' => $result['phone'],
                'operator' => $result['operator'],
                'operator_label' => $result['operator_label'],
                'auto_corrected' => $result['auto_corrected'],
                'message' => 'Numéro validé ('.$result['operator_label'].')',
            ]);
        } catch (LabPayException) {
            return response()->json([
                'valid' => false,
                'message' => LabPayPhoneService::INVALID_MESSAGE,
            ], 422);
        }
    }
}
