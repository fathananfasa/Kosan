<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreBulkRoomsRequest;
use App\Models\Facility;
use App\Models\Property;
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
}
