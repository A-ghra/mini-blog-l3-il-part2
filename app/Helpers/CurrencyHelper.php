<?php

namespace App\Helpers;

class CurrencyHelper
{
    public const CODE = 'CDF';

    public static function format(float|int|string|null $amount, int $decimals = 0): string
    {
        $numeric = is_numeric($amount) ? (float) $amount : 0.0;

        return self::CODE.' '.number_format($numeric, $decimals, ',', ' ');
    }
}
