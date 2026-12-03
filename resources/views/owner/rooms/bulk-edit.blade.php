<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Ubah Kamar Massal &mdash; {{ $property->name }}</h2>
            <a href="{{ route('owner.properties.rooms.index', $property) }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Kembali ke daftar kamar</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl sm:px-6 lg:px-8">
            <div class="homey-card p-6">
                <form method="POST" action="{{ route('owner.properties.rooms.bulk-update', $property) }}" class="space-y-6">
                    @csrf
                    @method('patch')

                    <div>
                        <x-input-label value="Pilih kamar" />
                        <div class="mt-2 grid gap-2 sm:grid-cols-3">
                            @foreach ($rooms as $room)
                                <label class="flex items-start gap-2 rounded-md border border-[var(--border)] p-3 text-sm">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" class="mt-1 rounded border-[var(--border)] text-[var(--primary)] shadow-sm focus:ring-[var(--primary)]"
                                           @checked(in_array($room->id, old('room_ids', [])))>
                                    <span>
                                        <span class="block font-medium text-[var(--ink)]">{{ $room->name }}</span>
                                        <span class="block text-xs text-[var(--muted)]">Rp {{ number_format($room->price_monthly, 0, ',', '.') }}</span>
                                        <span class="block text-xs text-[var(--muted)]">{{ $room->facilities->pluck('name')->join(', ') ?: 'Tanpa fasilitas' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('room_ids')" class="mt-2" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="price_monthly" value="Harga baru (kosongkan jika tidak diubah)" />
                            <x-text-input id="price_monthly" name="price_monthly" type="number" min="0" step="1000"
                                          class="mt-1 block w-full" :value="old('price_monthly')" placeholder="1500000" />
                            <x-input-error :messages="$errors->get('price_monthly')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="facilities_action" value="Aksi fasilitas" />
                            <select id="facilities_action" name="facilities_action"
                                    class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">
                                <option value="none" @selected(old('facilities_action', 'none') === 'none')>Tidak diubah</option>
                                <option value="add" @selected(old('facilities_action') === 'add')>Tambah fasilitas</option>
                                <option value="remove" @selected(old('facilities_action') === 'remove')>Hapus fasilitas</option>
                            </select>
                            <x-input-error :messages="$errors->get('facilities_action')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label value="Fasilitas yang ditambah/dihapus" />
                        <div class="mt-2 grid gap-2 sm:grid-cols-3">
                            @foreach ($facilities as $facility)
                                <label class="flex items-center gap-2 text-sm text-[var(--ink)]">
                                    <input type="checkbox" name="facilities[]" value="{{ $facility->id }}"
                                           class="rounded border-[var(--border)] text-[var(--primary)] shadow-sm focus:ring-[var(--primary)]"
                                           @checked(in_array($facility->id, old('facilities', [])))>
                                    {{ $facility->name }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('facilities')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('owner.properties.rooms.index', $property) }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Batal</a>
                        <x-primary-button>Simpan perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
