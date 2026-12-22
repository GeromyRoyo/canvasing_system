<?php

namespace App\Enums;

enum UserRole: string
{
    case Employee = 'employee';
    case Head = 'head';
    case Supplier = 'supplier';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Employee',
            self::Head => 'Organization Head',
            self::Supplier => 'Supplier',
            self::Admin => 'Administrator',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Employee => 'badge-member',
            self::Head => 'badge-head',
            self::Supplier => 'badge-featured',
            self::Admin => 'badge-approved',
        };
    }

    public function landingRoute(): string
    {
        return $this === self::Supplier ? 'portal.dashboard' : 'dashboard';
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
