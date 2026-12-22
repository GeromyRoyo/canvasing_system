<?php

namespace App\Support;

class Money
{
    public static function format(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 2, '.', ',');

        return $withSymbol ? config('canvass.currency_symbol', '₱').$formatted : $formatted;
    }
}
