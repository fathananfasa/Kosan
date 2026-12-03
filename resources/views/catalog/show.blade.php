@extends('layouts.public')

@section('title', $property->name)

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @php($whatsapp = $property->whatsappUrl())

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <nav class="mb-4 text-sm text-[var(--muted)]">
            <a href="{{ route('catalog.index') }}" class="hover:text-[var(--ink)]">Cari Kos</a>
            <span class="mx-2">/</span>
            <span class="text-[var(--ink)]">{{ $property->name }}</span>
        </nav>

        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-[var(--ink)]">{{ $property->name }}</h1>
                <p class="mt-1 text-[var(--muted)]">
                    {{ $property->address }}{{ $property->district ? ', '.$property->district : '' }}, {{ $property->city }}
                </p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-[var(--ink)]">{{ $property->type->label() }}</span>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-[var(--ink)]">Penghuni {{ $property->gender_type->label() }}</span>
                </div>
            </div>

            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener"
                   class="rounded-md bg-[var(--primary)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--primary-dark)]">
                    Hubungi Pemilik via WhatsApp
                </a>
            @endif
        </div>

        @if ($photos->isNotEmpty())
            <div class="mb-8 grid gap-3 sm:grid-cols-2">
                @foreach ($photos->take(6) as $photo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->path) }}"
                         alt="Foto {{ $property->name }}"
                         class="h-64 w-full rounded-xl object-cover {{ $loop->first ? 'sm:col-span-2' : '' }}">
                @endforeach
            </div>
        @else
            <div class="mb-8 flex h-56 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-sky-100 text-sm font-medium text-[var(--primary)]/70">
                Foto properti belum tersedia
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                <section class="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Tentang properti</h2>
                    <p class="mt-2 whitespace-pre-line text-[var(--ink)]">{{ $property->description ?: 'Belum ada deskripsi.' }}</p>
                </section>

                <section class="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Kamar</h2>
                    <p class="mt-1 text-sm text-[var(--muted)]">Kamar dikelompokkan berdasarkan harga dan fasilitas yang sama.</p>

                    <div class="mt-4 space-y-3">
                        @foreach ($groups as $group)
                            <details class="rounded-lg border border-[var(--border)]" data-testid="room-group" open>
                                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 bg-gray-50 px-4 py-3">
                                    <div>
                                        <div class="font-semibold text-[var(--ink)]">{{ $group['label'] }}</div>
                                        <div class="text-sm text-[var(--muted)]">Rp {{ number_format($group['price'], 0, ',', '.') }} / bulan</div>
                                    </div>
                                    <div class="text-sm font-medium text-[var(--primary)]">
                                        {{ $group['available'] }} dari {{ $group['total'] }} tersedia
                                    </div>
                                </summary>

                                <ul class="divide-y divide-gray-100">
                                    @foreach ($group['rooms'] as $room)
                                        <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                                            <div>
                                                <div class="font-medium text-[var(--ink)]">Kamar {{ $room->name }}</div>
                                                <div class="text-[var(--muted)]">
                                                    {{ $room->size_m2 ? $room->size_m2.' m²' : 'Ukuran belum diisi' }}
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span @class([
                                                    'rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                    'bg-[var(--soft-green)] text-[var(--primary)]' => $room->status === \App\Enums\RoomStatus::Available,
                                                    'bg-amber-100 text-amber-700' => $room->status === \App\Enums\RoomStatus::Occupied,
                                                    'bg-gray-100 text-[var(--muted)]' => $room->status === \App\Enums\RoomStatus::Maintenance,
                                                ])>
                                                    {{ $room->status->label() }}
                                                </span>

                                                @if ($room->status === \App\Enums\RoomStatus::Available)
                                                    @auth
                                                        @if (auth()->user()->role === \App\Enums\UserRole::Tenant)
                                                            <a href="{{ route('bookings.create', $room) }}"
                                                               class="rounded-md bg-[var(--primary)] px-3 py-1 text-xs font-semibold text-white hover:bg-[var(--primary-dark)]">
                                                                Pesan
                                                            </a>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('login') }}"
                                                           class="rounded-md bg-[var(--primary)] px-3 py-1 text-xs font-semibold text-white hover:bg-[var(--primary-dark)]">
                                                            Pesan
                                                        </a>
                                                    @endauth
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Lokasi</h2>

                    @if ($property->latitude !== null && $property->longitude !== null)
                        <div id="property-map" data-latitude="{{ $property->latitude }}" data-longitude="{{ $property->longitude }}"
                             class="mt-3 h-64 w-full rounded-lg border border-[var(--border)]"></div>
                        <a href="https://www.openstreetmap.org/?mlat={{ $property->latitude }}&mlon={{ $property->longitude }}#map=16/{{ $property->latitude }}/{{ $property->longitude }}"
                           target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-[var(--primary)] hover:underline">
                            Buka di OpenStreetMap
                        </a>
                    @else
                        <p class="mt-2 text-sm text-[var(--muted)]">Koordinat lokasi belum diisi pemilik.</p>
                    @endif
                </section>

                <section class="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Tertarik?</h2>
                    <p class="mt-1 text-sm text-[var(--muted)]">Hubungi pemilik untuk bertanya atau mengatur jadwal lihat kamar.</p>
                    @if ($whatsapp)
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener"
                           class="mt-4 inline-flex w-full items-center justify-center rounded-md bg-[var(--primary)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--primary-dark)]">
                            Chat via WhatsApp
                        </a>
                    @else
                        <p class="mt-4 text-sm text-[var(--muted)]">Nomor WhatsApp pemilik belum tersedia.</p>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection

@if ($property->latitude !== null && $property->longitude !== null)
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const element = document.getElementById('property-map');

                if (!element) {
                    return;
                }

                const latitude = parseFloat(element.dataset.latitude);
                const longitude = parseFloat(element.dataset.longitude);
                const map = L.map(element).setView([latitude, longitude], 16);

               L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
}).addTo(map);

                L.marker([latitude, longitude]).addTo(map);
            });
        </script>
    @endpush
@endif
