<?php

namespace App\Enums;

enum CanvassingStatus: string
{
    case Processed = 'processed';
    case SentToSuppliers = 'sent_to_suppliers';
    case AwaitingQuotations = 'awaiting_quotations';
    case QuotationsReceived = 'quotations_received';
    case Completed = 'completed';

    public function label(): string
    {
        return $this === self::Completed ? 'Completed' : 'Processed';
    }

    public function badgeClass(): string
    {
        return $this === self::Completed ? 'badge-approved' : 'badge-submitted';
    }

    public function isOpen(): bool
    {
        return $this !== self::Completed;
    }

    /**
     * Internal in-progress states all display as "Processed".
     *
     * @return array<int, string>
     */
    public static function inProgressValues(): array
    {
        return [
            self::Processed->value,
            self::SentToSuppliers->value,
            self::AwaitingQuotations->value,
            self::QuotationsReceived->value,
        ];
    }

    public static function options(): array
    {
        return [
            self::Processed->value => 'Processed',
            self::Completed->value => 'Completed',
        ];
    }
}
