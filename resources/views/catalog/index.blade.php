@extends('layouts.public')

@section('title', 'Cari Kos dan Kontrakan')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-4xl font-bold tracking-tight text-[var(--ink)]">Temukan ruang yang pas.</h1>
                <p class="mt-2 max-w-xl text-[var(--muted)]">Bandingkan lokasi, harga, dan fasilitas dalam satu pandangan yang jernih.</p>
            </div>
            <span class="rounded-full bg-[var(--highlight)] px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-[var(--ink)]">{{ $properties->total() }} hasil</span>
        </div>

        <form method="GET" action="{{ route('catalog.index') }}" class="mb-8 rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-6 shadow-[0_10px_26px_rgba(23,33,43,.05)]">
            @php($selectedFacilities = array_map('intval', (array) old('facilities', $filters['facilities'] ?? [])))

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="city" class="text-sm font-medium text-[var(--ink)]">Lokasi</label>
                    <input id="city" name="city" type="text" list="cities" value="{{ old('city', $filters['city'] ?? '') }}"
                           placeholder="Kota atau kecamatan"
                           class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <datalist id="cities">
                        @foreach ($cities as $city)
                            <option value="{{ $city }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="min_price" class="text-sm font-medium text-[var(--ink)]">Harga minimum</label>
                    <input id="min_price" name="min_price" type="number" min="0" step="50000"
                           value="{{ old('min_price', $filters['min_price'] ?? '') }}" placeholder="Rp"
                           class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                </div>

                <div>
                    <label for="max_price" class="text-sm font-medium text-[var(--ink)]">Harga maksimum</label>
                    <input id="max_price" name="max_price" type="number" min="0" step="50000"
                           value="{{ old('max_price', $filters['max_price'] ?? '') }}" placeholder="Rp"
                           class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                </div>

                <div>
                    <label for="sort" class="text-sm font-medium text-[var(--ink)]">Urutkan</label>
                    <select id="sort" name="sort"
                            class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                        <option value="newest" @selected(old('sort', $filters['sort'] ?? 'newest') === 'newest')>Terbaru</option>
                        <option value="price_asc" @selected(old('sort', $filters['sort'] ?? '') === 'price_asc')>Harga termurah</option>
                        <option value="price_desc" @selected(old('sort', $filters['sort'] ?? '') === 'price_desc')>Harga termahal</option>
                    </select>
                </div>

                <div>
                    <label for="type" class="text-sm font-medium text-[var(--ink)]">Tipe</label>
                    <select id="type" name="type"
                            class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                        <option value="">Semua tipe</option>
                        @foreach (\App\Enums\PropertyType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('type', $filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="gender_type" class="text-sm font-medium text-[var(--ink)]">Jenis penghuni</label>
                    <select id="gender_type" name="gender_type"
                            class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-gray-500 focus:ring-gray-500">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\GenderType::cases() as $gender)
                            <option value="{{ $gender->value }}" @selected(old('gender_type', $filters['gender_type'] ?? '') === $gender->value)>{{ $gender->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <span class="text-sm font-medium text-[var(--ink)]">Fasilitas</span>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                    @foreach ($facilities as $facility)
                        <label class="inline-flex items-center gap-2 text-sm text-[var(--ink)]">
                            <input type="checkbox" name="facilities[]" value="{{ $facility->id }}"
                                   @checked(in_array($facility->id, $selectedFacilities, true))
                                   class="rounded border-[var(--border)] text-[var(--ink)] focus:ring-gray-500">
                            {{ $facility->name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 flex items-center gap-3">
                <button type="submit" class="homey-button">
                    Terapkan filter
                </button>
                <a href="{{ route('catalog.index') }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Reset</a>
            </div>
        </form>

        <div class="mb-4 text-sm text-[var(--muted)]">{{ $properties->total() }} properti ditemukan</div>

        @if ($properties->isEmpty())
            <div class="rounded-xl border border-dashed border-[var(--border)] bg-[var(--surface)] p-12 text-center">
                <h2 class="text-lg font-semibold text-[var(--ink)]">Belum ada properti yang cocok</h2>
                <p class="mt-1 text-sm text-[var(--muted)]">Coba ubah lokasi, harga, atau fasilitas yang dipilih.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($properties as $property)
                    @php($cover = $property->coverPhotoPath())
                    <a href="{{ route('catalog.show', $property->slug) }}" data-testid="catalog-card"
                       class="catalog-card group overflow-hidden transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-gradient-to-br from-emerald-100 to-sky-100">
                            @if ($cover)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover) }}"
                                     alt="Foto {{ $property->name }}"
                                     class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-full items-center justify-center text-sm font-medium text-[var(--primary)]/70">
                                    {{ $property->name }}
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="font-semibold text-[var(--ink)]">{{ $property->name }}</h2>
                                <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-[var(--muted)]">
                                    {{ $property->type->label() }}
                                </span>
                            </div>

                            <p class="text-sm text-[var(--muted)]">
                                {{ $property->district ? $property->district.', ' : '' }}{{ $property->city }}
                            </p>

                            @if ($property->catalog_available_count > 0)
                                <p class="text-lg font-semibold text-[var(--primary)]">
                                    Mulai dari Rp {{ number_format($property->catalog_min_price, 0, ',', '.') }}
                                </p>
                                <p class="text-sm text-[var(--muted)]">{{ $property->catalog_available_count }} kamar tersedia</p>
                            @else
                                <p class="text-lg font-semibold text-gray-400">Penuh</p>
                                <p class="text-sm text-[var(--muted)]">Belum ada kamar tersedia</p>
                            @endif

                            <p class="text-xs uppercase tracking-wide text-gray-400">{{ $property->gender_type->label() }}</p>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $properties->links() }}
            </div>
        @endif
    </div>
@endsection
