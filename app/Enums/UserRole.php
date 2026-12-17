<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Marketing = 'marketing';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Marketing => 'Tim Marketing',
        };
    }
}
