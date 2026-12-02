<?php

namespace App\Enums;

enum GenderType: string
{
    case Putra = 'putra';
    case Putri = 'putri';
    case Campur = 'campur';

    public function label(): string
    {
        return match ($this) {
            self::Putra => 'Putra',
            self::Putri => 'Putri',
            self::Campur => 'Campur',
        };
    }
}
