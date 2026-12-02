<?php

namespace App\Enums;

enum PropertyType: string
{
    case Kos = 'kos';
    case Kontrakan = 'kontrakan';

    public function label(): string
    {
        return match ($this) {
            self::Kos => 'Kos',
            self::Kontrakan => 'Kontrakan',
        };
    }
}
