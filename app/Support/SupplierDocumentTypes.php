<?php

namespace App\Support;

final class SupplierDocumentTypes
{
    public const BUSINESS_PERMIT = 'Business permit';

    public const REGISTRATION = 'Registration';

    public const ACCREDITATION = 'Accreditation';

    public const STOCK_ITEMS = 'Available Stock Items';

    public const OTHER = 'Other';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::BUSINESS_PERMIT,
            self::REGISTRATION,
            self::ACCREDITATION,
            self::STOCK_ITEMS,
            self::OTHER,
        ];
    }
}
