@php($room = $room ?? null)

<form method="POST"
      action="{{ $room ? route('owner.properties.rooms.update', [$property, $room]) : route('owner.properties.rooms.store', $property) }}"
      enctype="multipart/form-data"
      class="space-y-5">
    @csrf
    @if ($room)
        @method('put')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Nama kamar" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                          :value="old('name', $room->name ?? '')" required autofocus placeholder="A 1" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="price_monthly" value="Harga bulanan (Rp)" />
            <x-text-input id="price_monthly" name="price_monthly" type="number" min="0" step="1000" class="mt-1 block w-full"
                          :value="old('price_monthly', $room->price_monthly ?? '')" required placeholder="800000" />
            <x-input-error :messages="$errors->get('price_monthly')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="size_m2" value="Ukuran (m²)" />
            <x-text-input id="size_m2" name="size_m2" type="number" min="1" class="mt-1 block w-full"
                          :value="old('size_m2', $room->size_m2 ?? '')" />
            <x-input-error :messages="$errors->get('size_m2')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="status" value="Status kamar" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">
                @foreach (App\Enums\RoomStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $room?->status?->value ?? 'available') === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" value="Deskripsi kamar" />
            <textarea id="description" name="description" rows="3"
                      class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">{{ old('description', $room->description ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label value="Fasilitas" />
            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                @foreach ($facilities as $facility)
                    <label class="flex items-center gap-2 text-sm text-[var(--ink)]">
                        <input type="checkbox" name="facilities[]" value="{{ $facility->id }}"
                               class="rounded border-[var(--border)] text-[var(--primary)] shadow-sm focus:ring-[var(--primary)]"
                               @checked(in_array($facility->id, old('facilities', $room?->facilities?->pluck('id')->all() ?? [])))>
                        {{ $facility->name }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('facilities')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="photos" value="Tambah foto" />
            <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                   class="mt-1 block w-full text-sm text-[var(--muted)]">
            <p class="mt-1 text-xs text-[var(--muted)]">JPG, PNG, atau WebP. Maksimal 4 MB per foto.</p>
            <x-input-error :messages="$errors->get('photos')" class="mt-2" />
            @foreach ($errors->get('photos.*') as $photoErrors)
                <x-input-error :messages="$photoErrors" class="mt-2" />
            @endforeach
        </div>

        @if ($room && $room->photos->isNotEmpty())
            <div class="sm:col-span-2">
                <x-input-label value="Foto saat ini" />
                <div class="mt-2 grid gap-3 sm:grid-cols-4">
                    @foreach ($room->photos as $photo)
                        <div class="rounded-md border border-[var(--border)] p-2">
                            <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="" class="h-24 w-full rounded object-cover">
                            <button type="submit" form="delete-photo-{{ $photo->id }}"
                                    class="mt-2 text-xs text-red-600 hover:text-red-800">Hapus foto</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('owner.properties.rooms.index', $property) }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Batal</a>
        <x-primary-button>{{ $room ? 'Simpan perubahan' : 'Simpan kamar' }}</x-primary-button>
    </div>
</form>

@if ($room && $room->photos->isNotEmpty())
    @foreach ($room->photos as $photo)
        <form id="delete-photo-{{ $photo->id }}" method="POST"
              action="{{ route('owner.properties.rooms.photos.destroy', [$property, $room, $photo->id]) }}">
            @csrf
            @method('delete')
        </form>
    @endforeach
@endif
