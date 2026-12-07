<?php

namespace App\Support;

final class Money
{
    /**
     * Format an amount using the organization's configured currency symbol.
     */
    public static function format(float|int|string|null $amount): string
    {
        return config('canvass.currency_symbol', '₱')
            .number_format((float) ($amount ?? 0), 2);
    }
}
