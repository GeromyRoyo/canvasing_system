<?php

namespace App\Enums;

enum ApprovalDecision: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Returned => 'Returned for revision',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Approved => 'badge-approved',
            self::Rejected => 'badge-rejected',
            self::Returned => 'badge-submitted',
        };
    }
}
