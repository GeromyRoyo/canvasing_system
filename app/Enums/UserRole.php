<?php

namespace App\Enums;

enum UserRole: string
{
    case Head = 'head';
    case Member = 'member';

    /**
     * Human friendly label used across the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Head => 'Head',
            self::Member => 'Member',
        };
    }

    /**
     * Options for select inputs.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
