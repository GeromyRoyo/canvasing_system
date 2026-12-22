<?php

namespace App\Enums;

enum RfqStatus: string
{
    case Sent = 'sent';
    case Responded = 'responded';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Awaiting Quotation',
            self::Responded => 'Quotation Received',
            self::Closed => 'Closed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Sent => 'badge-submitted',
            self::Responded => 'badge-approved',
            self::Closed => 'badge-inactive',
        };
    }
}
