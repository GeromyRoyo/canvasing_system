<?php

namespace App\Enums;

enum AwardType: string
{
    case Single = 'single';
    case Split = 'split';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Single award',
            self::Split => 'Split award',
        };
    }
}
