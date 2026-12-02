<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreRoomRequest;
use App\Http\Requests\Owner\UpdateRoomRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Services\RoomPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private readonly RoomPhotoService $photos) {}

    public function index(Property $property): View
    {
        $this->authorize('view', $property);

        $rooms = $property->rooms()
            ->with(['facilities', 'photos'])
            ->orderBy('name')
            ->get();

        return view('owner.rooms.index', compact('property', 'rooms'));
    }

    public function create(Property $property): View
    {
        $this->authorize('update', $property);

        return view('owner.rooms.create', [
            'property' => $property,
            'facilities' => Facility::orderBy('name')->get(),
        ]);
    }

    public function store(StoreRoomRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->safe()->except(['facilities', 'photos']);

        $room = $property->rooms()->create($data);
        $room->facilities()->sync($request->input('facilities', []));

        if ($request->hasFile('photos')) {
            $this->photos->store($room, $request->file('photos'));
        }

        return redirect()
            ->route('owner.properties.rooms.index', $property)
            ->with('status', 'Kamar berhasil ditambahkan.');
    }

    public function edit(Property $property, Room $room): View
    {
        $this->authorizeRoom($property, $room);

        return view('owner.rooms.edit', [
            'property' => $property,
            'room' => $room->load(['facilities', 'photos']),
            'facilities' => Facility::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateRoomRequest $request, Property $property, Room $room): RedirectResponse
    {
        $this->authorizeRoom($property, $room);

        $data = $request->safe()->except(['facilities', 'photos']);
        $room->update($data);

        if ($request->has('facilities') || $request->isMethod('put')) {
            $room->facilities()->sync($request->input('facilities', []));
        }

        if ($request->hasFile('photos')) {
            $this->photos->store($room, $request->file('photos'));
        }

        return redirect()
            ->route('owner.properties.rooms.index', $property)
            ->with('status', 'Kamar berhasil diperbarui.');
    }

    public function destroy(Request $request, Property $property, Room $room): RedirectResponse
    {
        $this->authorizeRoom($property, $room);

        if ($room->bookings()->exists()) {
            return back()->withErrors([
                'room' => 'Kamar ini sudah punya riwayat booking, jadi tidak bisa dihapus. Riwayat transaksi harus tetap tersimpan.',
            ]);
        }

        foreach ($room->photos as $photo) {
            $this->photos->delete($photo);
        }

        $room->delete();

        return redirect()
            ->route('owner.properties.rooms.index', $property)
            ->with('status', 'Kamar berhasil dihapus.');
    }

    public function destroyPhoto(Property $property, Room $room, int $photo): RedirectResponse
    {
        $this->authorizeRoom($property, $room);

        $roomPhoto = $room->photos()->findOrFail($photo);
        $this->photos->delete($roomPhoto);

        return back()->with('status', 'Foto berhasil dihapus.');
    }

    private function authorizeRoom(Property $property, Room $room): void
    {
        $this->authorize('update', $room);

        abort_unless($room->property_id === $property->id, 404);
    }
}
