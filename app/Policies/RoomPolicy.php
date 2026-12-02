<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->value === 'owner';
    }

    public function view(User $user, Room $room): bool
    {
        return $this->owns($user, $room);
    }

    public function create(User $user): bool
    {
        return $user->role->value === 'owner';
    }

    public function update(User $user, Room $room): bool
    {
        return $this->owns($user, $room);
    }

    public function delete(User $user, Room $room): bool
    {
        return $this->owns($user, $room);
    }

    private function owns(User $user, Room $room): bool
    {
        return $user->role->value === 'owner'
            && $room->property()->where('owner_id', $user->id)->exists();
    }
}
