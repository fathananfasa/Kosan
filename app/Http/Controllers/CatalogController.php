<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Support\RoomGroupPresenter;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(CatalogFilterRequest $request): View
    {
        $filters = $request->filters();

        $properties = Property::query()
            ->catalog($filters)
            ->with(['rooms' => fn ($query) => $query->with('photos')->orderBy('name')])
            ->paginate(12)
            ->withQueryString();

        $facilities = Facility::query()->orderBy('name')->get();
        $cities = Property::query()->published()->distinct()->orderBy('city')->pluck('city');

        return view('catalog.index', compact('properties', 'filters', 'facilities', 'cities'));
    }

    public function show(string $slug): View
    {
        $property = Property::query()
            ->published()
            ->where('slug', $slug)
            ->with(['rooms' => fn ($query) => $query->with(['facilities', 'photos'])->orderBy('price_monthly')->orderBy('name')])
            ->firstOrFail();

        $groups = RoomGroupPresenter::group($property->rooms);
        $photos = $property->rooms
            ->flatMap(fn (Room $room) => $room->photos)
            ->unique('id')
            ->values();

        return view('catalog.show', compact('property', 'groups', 'photos'));
    }
}
