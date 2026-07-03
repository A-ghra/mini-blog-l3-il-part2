<?php

namespace App\Support;

use App\Exceptions\LabPayException;
use App\Services\LabPayPhoneService;

/**
 * @deprecated Utiliser LabPayPhoneService — conservé pour constantes de référence et compatibilité.
 */
class LabPayOperator
{
    public const MPESA = LabPayPhoneService::MPESA;

    public const AIRTEL_MONEY = LabPayPhoneService::AIRTEL_MONEY;

    public const ORANGE_MONEY = LabPayPhoneService::ORANGE_MONEY;

    public const OPERATORS = LabPayPhoneService::OPERATORS;

    public const REFERENCE_MPESA_PHONE_LOCAL = LabPayPhoneService::REFERENCE_MPESA_PHONE_LOCAL;

    public const REFERENCE_MPESA_PHONE_INTERNATIONAL = LabPayPhoneService::REFERENCE_MPESA_PHONE_INTERNATIONAL;

    public const RAW_INPUT_REGEX = LabPayPhoneService::RAW_INPUT_REGEX;

    public static function normalize(string $phone): string
    {
        return LabPayPhoneService::normalizePhone($phone);
    }

    public static function normalizePhone(string $phone): string
    {
        return LabPayPhoneService::normalizePhone($phone);
    }

    /**
     * @throws LabPayException
     */
    public static function detectOperator(string $phone): string
    {
        return LabPayPhoneService::detectOperator($phone);
    }

    /**
     * @return array{phone: string, operator: string}
     *
     * @throws LabPayException
     */
    public static function validateOrFail(string $phone, ?string $operator = null): array
    {
        $result = LabPayPhoneService::validateOrFail($phone, $operator);

        return [
            'phone' => $result['phone'],
            'operator' => $result['operator'],
        ];
    }

    /**
     * @return array{phone: string, operator: string, operator_label: string, auto_corrected: bool}
     *
     * @throws LabPayException
     */
    public static function validateAndNormalize(string $phone, ?string $operator = null): array
    {
        return LabPayPhoneService::validateOrFail($phone, $operator);
    }

    public static function detect(string $normalizedPhone): ?string
    {
        return RdcPhoneValidator::detect($normalizedPhone);
    }

    public static function resolveOperatorKey(string $provider): ?string
    {
        return LabPayPhoneService::resolveOperator($provider);
    }

    public static function label(string $operator): string
    {
        return LabPayPhoneService::label($operator);
    }
}
