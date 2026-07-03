<?php

use App\Helpers\CurrencyHelper;

if (! function_exists('format_cdf')) {
    function format_cdf(float|int|string|null $amount, int $decimals = 0): string
    {
        return CurrencyHelper::format($amount, $decimals);
    }
}
