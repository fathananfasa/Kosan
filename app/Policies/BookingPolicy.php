<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function cancel(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tenant_id
            && $booking->status === BookingStatus::Active;
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->id === $booking->tenant_id) {
            return true;
        }

        return $user->role === UserRole::Owner
            && $booking->room->property->owner_id === $user->id;
    }
}
