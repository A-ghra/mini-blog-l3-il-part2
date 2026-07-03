<?php

namespace App\Support;

use App\Exceptions\LabPayException;
use App\Services\LabPayPhoneService;

/**
 * @deprecated Utiliser LabPayPhoneService — conservé pour compatibilité tests / imports existants.
 */
class RdcPhoneValidator
{
    public const MPESA = LabPayPhoneService::MPESA;

    public const AIRTEL_MONEY = LabPayPhoneService::AIRTEL_MONEY;

    public const ORANGE_MONEY = LabPayPhoneService::ORANGE_MONEY;

    public const OPERATORS = LabPayPhoneService::OPERATORS;

    public const INVALID_MESSAGE = LabPayPhoneService::INVALID_MESSAGE;

    public const RAW_INPUT_REGEX = LabPayPhoneService::RAW_INPUT_REGEX;

    public const GENERAL_REGEX = LabPayPhoneService::E164_REGEX;

    /**
     * @return array{phone: string, operator: string, operator_label: string, auto_corrected: bool}
     *
     * @throws LabPayException
     */
    public static function validateAndNormalize(string $phone, ?string $requestedOperator = null): array
    {
        return LabPayPhoneService::validateOrFail($phone, $requestedOperator);
    }

    /**
     * @return array{phone: string, operator: string}
     *
     * @throws LabPayException
     */
    public static function validate(string $phone, ?string $operator = null): array
    {
        $result = LabPayPhoneService::validateOrFail($phone, $operator);

        return [
            'phone' => $result['phone'],
            'operator' => $result['operator'],
        ];
    }

    public static function normalizeRdcPhone(string $phone): string
    {
        return LabPayPhoneService::normalizePhone($phone);
    }

    public static function normalize(string $phone): string
    {
        return LabPayPhoneService::normalizePhone($phone);
    }

    public static function detect(string $normalizedPhone): ?string
    {
        try {
            return LabPayPhoneService::detectOperator($normalizedPhone);
        } catch (LabPayException) {
            return null;
        }
    }

    public static function resolveOperator(string $provider): ?string
    {
        return LabPayPhoneService::resolveOperator($provider);
    }

    public static function label(string $operator): string
    {
        return LabPayPhoneService::label($operator);
    }
}
