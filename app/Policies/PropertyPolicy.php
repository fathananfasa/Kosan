<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->value === 'owner';
    }

    public function view(User $user, Property $property): bool
    {
        return $this->owns($user, $property);
    }

    public function create(User $user): bool
    {
        return $user->role->value === 'owner';
    }

    public function update(User $user, Property $property): bool
    {
        return $this->owns($user, $property);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->owns($user, $property);
    }

    private function owns(User $user, Property $property): bool
    {
        return $user->role->value === 'owner' && $property->owner_id === $user->id;
    }
}
