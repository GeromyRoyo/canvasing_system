<?php

namespace App\Enums;

enum AccreditationStatus: string
{
    case Pending = 'pending';
    case Accredited = 'accredited';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Accredited => 'Accredited',
            self::Rejected => 'Not accredited',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-submitted',
            self::Accredited => 'badge-approved',
            self::Rejected => 'badge-rejected',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
