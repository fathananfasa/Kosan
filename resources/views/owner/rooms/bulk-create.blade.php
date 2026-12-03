<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Tambah Kamar Massal &mdash; {{ $property->name }}</h2>
            <a href="{{ route('owner.properties.rooms.index', $property) }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Kembali ke daftar kamar</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="homey-card p-6">
                <p class="mb-6 text-sm text-[var(--muted)]">
                    Buat beberapa kamar sekaligus dengan harga dan fasilitas yang sama. Contoh: prefix <strong>A</strong>,
                    nomor awal <strong>1</strong>, jumlah <strong>5</strong> akan membuat kamar &ldquo;A 1&rdquo; sampai &ldquo;A 5&rdquo;.
                    Ulangi form ini untuk kelompok harga lain.
                </p>

                <form method="POST" action="{{ route('owner.properties.rooms.bulk-store', $property) }}" class="space-y-5">
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <x-input-label for="prefix" value="Prefix nama" />
                            <x-text-input id="prefix" name="prefix" type="text" class="mt-1 block w-full"
                                          :value="old('prefix')" required placeholder="A" />
                            <x-input-error :messages="$errors->get('prefix')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="start_number" value="Nomor awal" />
                            <x-text-input id="start_number" name="start_number" type="number" min="1" class="mt-1 block w-full"
                                          :value="old('start_number', 1)" required />
                            <x-input-error :messages="$errors->get('start_number')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="count" value="Jumlah (maks 50)" />
                            <x-text-input id="count" name="count" type="number" min="1" max="50" class="mt-1 block w-full"
                                          :value="old('count', 5)" required />
                            <x-input-error :messages="$errors->get('count')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="price_monthly" value="Harga bulanan (Rp)" />
                            <x-text-input id="price_monthly" name="price_monthly" type="number" min="0" step="1000" class="mt-1 block w-full"
                                          :value="old('price_monthly')" required placeholder="800000" />
                            <x-input-error :messages="$errors->get('price_monthly')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="size_m2" value="Ukuran (m²)" />
                            <x-text-input id="size_m2" name="size_m2" type="number" min="1" class="mt-1 block w-full"
                                          :value="old('size_m2')" />
                            <x-input-error :messages="$errors->get('size_m2')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="description" value="Deskripsi kamar" />
                        <textarea id="description" name="description" rows="3"
                                  class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label value="Fasilitas" />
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
                        <x-primary-button>Buat kamar</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
