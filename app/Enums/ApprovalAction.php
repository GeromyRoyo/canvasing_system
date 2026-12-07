<?php

namespace App\Enums;

enum ApprovalAction: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    public function status(): CanvassStatus
    {
        return match ($this) {
            self::Approved => CanvassStatus::Approved,
            self::Rejected => CanvassStatus::Rejected,
        };
    }
}
