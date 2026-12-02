<?php

namespace App\Enums;

enum UserRole: string
{
    case Tenant = 'tenant';
    case Owner = 'owner';
    case Admin = 'admin';

    /**
     * Peran yang boleh dipilih sendiri saat registrasi.
     *
     * @return array<int, string>
     */
    public static function selfAssignable(): array
    {
        return [self::Tenant->value, self::Owner->value];
    }
}
