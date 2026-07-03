<?php

namespace App\Services;

use App\Exceptions\LabPayException;

/**
 * Source unique de vérité — validation, normalisation et opérateurs mobile money RDC (LabPay).
 */
class LabPayPhoneService
{
    public const MPESA = 'mpesa';

    public const AIRTEL_MONEY = 'airtel_money';

    public const ORANGE_MONEY = 'orange_money';

    public const OPERATORS = [
        self::MPESA,
        self::AIRTEL_MONEY,
        self::ORANGE_MONEY,
    ];

    public const INVALID_MESSAGE = 'Numéro RDC invalide ou non supporté par LabPay';

    public const REFERENCE_MPESA_PHONE_LOCAL = '0814680761';

    public const REFERENCE_MPESA_PHONE_INTERNATIONAL = '+243814680761';

    /** Saisie brute : +243, 243 ou 0 + préfixe RDC + 7 chiffres. */
    public const RAW_INPUT_REGEX = '/^(\+243|0|243)(81|82|83|84|85|87|88|89|97|98|99)[0-9]{7}$/';

    /** Format E.164 normalisé. */
    public const E164_REGEX = '/^\+243(81|82|83|84|85|87|88|89|97|98|99)[0-9]{7}$/';

    /** @var array<string, list<string>> */
    private const PREFIX_MAP = [
        self::MPESA => ['81', '82', '83', '87', '88', '89'],
        self::ORANGE_MONEY => ['84', '85'],
        self::AIRTEL_MONEY => ['97', '98', '99'],
    ];

    public static function sanitize(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
    }

    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\s+/', '', trim($phone));
        $phone = self::sanitize($phone);

        if (str_starts_with($phone, '+243')) {
            return '+243'.(preg_replace('/\D/', '', substr($phone, 4)) ?? '');
        }

        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
            return '+243'.substr($phone, 1);
        }

        if (str_starts_with($phone, '243') && strlen($phone) === 12) {
            return '+'.$phone;
        }

        return $phone;
    }

    /** @alias normalizePhone */
    public static function normalize(string $phone): string
    {
        return self::normalizePhone($phone);
    }

    public static function validate(string $phone, ?string $provider = null): bool
    {
        try {
            self::validateOrFail($phone, $provider);

            return true;
        } catch (LabPayException) {
            return false;
        }
    }

    /**
     * @throws LabPayException
     */
    public static function detectOperator(string $phone): string
    {
        $normalized = self::normalizePhone($phone);

        if (! preg_match(self::E164_REGEX, $normalized)) {
            throw new LabPayException(self::INVALID_MESSAGE);
        }

        $prefix = substr($normalized, 4, 2);

        foreach (self::PREFIX_MAP as $operator => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $operator;
            }
        }

        throw new LabPayException(self::INVALID_MESSAGE);
    }

    /**
     * @return array{phone: string, operator: string, operator_label: string, auto_corrected: bool}
     *
     * @throws LabPayException
     */
    public static function validateOrFail(string $phone, ?string $provider = null): array
    {
        $sanitized = self::sanitize($phone);

        if ($sanitized === '' || ! preg_match(self::RAW_INPUT_REGEX, $sanitized)) {
            throw new LabPayException(self::INVALID_MESSAGE);
        }

        if (preg_match('/^\+?254|^254/', $sanitized)) {
            throw new LabPayException(self::INVALID_MESSAGE);
        }

        $normalized = self::normalizePhone($sanitized);

        if (! preg_match(self::E164_REGEX, $normalized)) {
            throw new LabPayException(self::INVALID_MESSAGE);
        }

        $detected = self::detectOperator($normalized);
        $autoCorrected = false;
        $operator = $detected;

        if ($provider !== null && $provider !== '') {
            $requested = self::resolveOperator($provider);

            if ($requested !== null && $requested !== $detected) {
                $autoCorrected = true;
                $operator = $detected;
            }
        }

        return [
            'phone' => $normalized,
            'operator' => $operator,
            'operator_label' => self::label($operator),
            'auto_corrected' => $autoCorrected,
        ];
    }

    public static function resolveOperator(string $provider): ?string
    {
        $key = strtolower(str_replace([' ', '-'], '_', trim($provider)));

        return match ($key) {
            'mpesa', 'm_pesa' => self::MPESA,
            'airtel', 'airtel_money' => self::AIRTEL_MONEY,
            'orange', 'orange_money' => self::ORANGE_MONEY,
            default => in_array($key, self::OPERATORS, true) ? $key : null,
        };
    }

    public static function label(string $operator): string
    {
        return match ($operator) {
            self::MPESA => 'M-Pesa (Vodacom)',
            self::AIRTEL_MONEY => 'Airtel Money',
            self::ORANGE_MONEY => 'Orange Money RDC',
            default => $operator,
        };
    }

    /**
     * Format attendu par l'API LabPay : 10 chiffres locaux (ex: 0814680761).
     *
     * @throws LabPayException
     */
    public static function toLabPayApiFormat(string $phone): string
    {
        $normalized = self::normalizePhone($phone);

        if (! preg_match(self::E164_REGEX, $normalized)) {
            throw new LabPayException(self::INVALID_MESSAGE);
        }

        return '0'.substr($normalized, 4);
    }
}
