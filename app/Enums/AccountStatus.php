<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu aktivasi',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }
}
