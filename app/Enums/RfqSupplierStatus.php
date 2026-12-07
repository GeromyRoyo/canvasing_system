<?php

namespace App\Enums;

enum RfqSupplierStatus: string
{
    case Invited = 'invited';
    case Sent = 'sent';
    case Responded = 'responded';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Invited',
            self::Sent => 'Sent',
            self::Responded => 'Responded',
            self::Declined => 'Declined',
        };
    }
}
