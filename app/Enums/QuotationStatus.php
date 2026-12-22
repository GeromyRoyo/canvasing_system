<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(): string
    {
        return $this === self::Draft ? 'Draft' : 'Submitted';
    }

    public function badgeClass(): string
    {
        return $this === self::Draft ? 'badge-draft' : 'badge-approved';
    }
}
