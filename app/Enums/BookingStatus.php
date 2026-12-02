<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Ended = 'ended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pembayaran',
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isLive(): bool
    {
        return in_array($this, [self::Pending, self::Active], true);
    }
}
