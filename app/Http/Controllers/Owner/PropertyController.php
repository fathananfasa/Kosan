<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePropertyRequest;
use App\Http\Requests\Owner\UpdatePropertyRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $properties = $request->user()
            ->properties()
            ->withCount('rooms')
            ->latest()
            ->paginate(10);

        return view('owner.properties.index', compact('properties'));
    }

    public function create(): View
    {
        return view('owner.properties.create');
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['name']);

        $request->user()->properties()->create($data);

        return redirect()
            ->route('owner.properties.index')
            ->with('status', 'Properti berhasil dibuat.');
    }

    public function edit(Property $property): View
    {
        $this->authorize('update', $property);

        return view('owner.properties.edit', compact('property'));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['name'], $property->id);

        $property->update($data);

        return redirect()
            ->route('owner.properties.index')
            ->with('status', 'Properti berhasil diperbarui.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        $this->authorize('delete', $property);

        if ($property->rooms()->whereHas('bookings')->exists()) {
            return back()->withErrors([
                'property' => 'Properti ini punya kamar dengan riwayat booking, jadi tidak bisa dihapus. Riwayat transaksi harus tetap tersimpan.',
            ]);
        }

        $property->delete();

        return redirect()
            ->route('owner.properties.index')
            ->with('status', 'Properti berhasil dihapus.');
    }

    public function publish(Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $property->update(['is_published' => true]);

        return back()->with('status', 'Properti diterbitkan.');
    }

    public function unpublish(Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $property->update(['is_published' => false]);

        return back()->with('status', 'Properti disembunyikan.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'properti';
        $slug = $base;
        $counter = 2;

        while (Property::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
