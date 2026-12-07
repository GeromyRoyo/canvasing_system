<?php

namespace App\Enums;

enum PurchaseRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ForCanvassing = 'for_canvassing';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::Pending => 'Pending approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::ForCanvassing => 'For canvassing',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'badge-draft',
            self::Submitted, self::Pending => 'badge-submitted',
            self::Approved, self::ForCanvassing => 'badge-approved',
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
