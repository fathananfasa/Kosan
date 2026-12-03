<?php

namespace App\Support;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Support\Collection;

final class RoomGroupPresenter
{
    /**
     * @param  Collection<int, Room>  $rooms
     * @return Collection<int, array{label: string, price: int, available: int, total: int, rooms: Collection<int, Room>}>
     */
    public static function group(Collection $rooms): Collection
    {
        return $rooms
            ->groupBy(fn (Room $room): string => $room->price_monthly.'|'.$room->facilities->pluck('id')->sort()->implode(','))
            ->map(function (Collection $group): array {
                /** @var Room $first */
                $first = $group->first();
                $facilityNames = $first->facilities->pluck('name');
                $hasPrivateBathroom = $facilityNames->contains('Kamar mandi dalam');
                $otherFacilities = $facilityNames
                    ->reject(fn (string $name): bool => $name === 'Kamar mandi dalam')
                    ->sort()
                    ->values();

                $labelParts = collect([$hasPrivateBathroom ? 'Kamar mandi dalam' : 'Kamar mandi luar'])
                    ->merge($otherFacilities);

                return [
                    'label' => $labelParts->implode(' + '),
                    'price' => $first->price_monthly,
                    'available' => $group
                        ->filter(fn (Room $room): bool => $room->status === RoomStatus::Available)
                        ->count(),
                    'total' => $group->count(),
                    'rooms' => $group->sortBy('name')->values(),
                ];
            })
            ->sortBy('price')
            ->values();
    }
}
