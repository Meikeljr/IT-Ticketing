<?php

namespace App\Enums;

enum ActivityVisibility: string
{
    case Internal = 'internal';
    case Public = 'public';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal',
            self::Public => 'Public',
        };
    }
}
