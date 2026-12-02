<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreBulkRoomsRequest;
use App\Http\Requests\Owner\UpdateBulkRoomsRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoomBulkController extends Controller
{
    public function create(Property $property): View
    {
        $this->authorize('update', $property);

        return view('owner.rooms.bulk-create', [
            'property' => $property,
            'facilities' => Facility::orderBy('name')->get(),
        ]);
    }

    public function store(StoreBulkRoomsRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $facilities = $request->input('facilities', []);

        DB::transaction(function () use ($request, $property, $facilities): void {
            foreach ($request->roomNames() as $name) {
                $room = $property->rooms()->create([
                    'name' => $name,
                    'price_monthly' => $request->integer('price_monthly'),
                    'size_m2' => $request->input('size_m2'),
                    'description' => $request->input('description'),
                    'status' => 'available',
                ]);

                $room->facilities()->sync($facilities);
            }
        });

        return redirect()
            ->route('owner.properties.rooms.index', $property)
            ->with('status', $request->integer('count').' kamar berhasil ditambahkan.');
    }

    public function edit(Property $property): View
    {
        $this->authorize('update', $property);

        return view('owner.rooms.bulk-edit', [
            'property' => $property,
            'rooms' => $property->rooms()->with('facilities')->orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateBulkRoomsRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $ids = array_values(array_unique(array_map('intval', $request->input('room_ids', []))));
        $price = $request->input('price_monthly');
        $action = $request->string('facilities_action')->toString();
        $facilities = array_map('intval', $request->input('facilities', []));

        DB::transaction(function () use ($property, $ids, $price, $action, $facilities): void {
            $rooms = $property->rooms()->whereIn('id', $ids)->get();

            foreach ($rooms as $room) {
                /** @var Room $room */
                if ($price !== null && $price !== '') {
                    $room->update(['price_monthly' => (int) $price]);
                }

                if ($action === 'add' && $facilities !== []) {
                    $room->facilities()->syncWithoutDetaching($facilities);
                }

                if ($action === 'remove' && $facilities !== []) {
                    $room->facilities()->detach($facilities);
                }
            }
        });

        return redirect()
            ->route('owner.properties.rooms.index', $property)
            ->with('status', count($ids).' kamar berhasil diperbarui.');
    }
}
