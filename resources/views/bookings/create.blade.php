<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Booking Kamar &mdash; {{ $room->property->name }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Kamar {{ $room->name }}</h3>
                        <p class="text-sm text-gray-600">{{ $room->property->name }} &middot; {{ $room->property->city }}</p>
                        @if ($room->size_m2)
                            <p class="text-sm text-gray-500">Ukuran {{ $room->size_m2 }} m&sup2;</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-semibold text-emerald-700">
                            Rp {{ number_format($room->price_monthly, 0, ',', '.') }}
                        </div>
                        <div class="text-sm text-gray-500">per bulan</div>
                    </div>
                </div>

                @if ($room->facilities->isNotEmpty())
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-gray-900">Fasilitas kamar</h4>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($room->facilities as $facility)
                                <li class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                    {{ $facility->name }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('bookings.store', $room) }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700">Tanggal mulai sewa</label>
                        <input id="start_date" name="start_date" type="date" required
                               min="{{ now()->toDateString() }}"
                               max="{{ now()->addDays(30)->toDateString() }}"
                               value="{{ old('start_date', now()->toDateString()) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <p class="mt-1 text-xs text-gray-500">Pilih tanggal antara hari ini dan 30 hari ke depan.</p>

                        @error('start_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        @error('room')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        @error('payment')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">
                        Harga sewa dikunci saat booking dibuat. Kamu akan diarahkan ke halaman pembayaran
                        Midtrans setelah menekan tombol di bawah.
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <a href="{{ route('catalog.show', $room->property->slug) }}"
                           class="text-sm text-gray-600 hover:text-gray-900">Kembali ke properti</a>
                        <button type="submit"
                                class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                            Lanjut ke pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
