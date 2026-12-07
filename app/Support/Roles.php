<?php

namespace App\Support;

final class Roles
{
    public const REQUESTOR = 'requestor';

    public const BUYER = 'buyer';

    public const VENDOR = 'vendor';

    public const APPROVER = 'approver';

    public const DEPARTMENT_HEAD = 'department_head';

    public const PURCHASING_MANAGER = 'purchasing_manager';

    public const FINANCE_OFFICER = 'finance_officer';

    public const GENERAL_MANAGER = 'general_manager';

    public const SYSTEM_ADMINISTRATOR = 'system_administrator';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::REQUESTOR,
            self::BUYER,
            self::VENDOR,
            self::APPROVER,
            self::DEPARTMENT_HEAD,
            self::PURCHASING_MANAGER,
            self::FINANCE_OFFICER,
            self::GENERAL_MANAGER,
            self::SYSTEM_ADMINISTRATOR,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function approverRoles(): array
    {
        return [
            self::APPROVER,
            self::DEPARTMENT_HEAD,
            self::PURCHASING_MANAGER,
            self::FINANCE_OFFICER,
            self::GENERAL_MANAGER,
        ];
    }
}
