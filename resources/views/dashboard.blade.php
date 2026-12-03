<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dasbor</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <p class="text-gray-700">Halo, <span class="font-semibold">{{ $user->name }}</span>.</p>
                <p class="mt-1 text-sm text-gray-500">
                    Masuk sebagai {{ $user->role === \App\Enums\UserRole::Owner ? 'Pemilik' : ($user->role === \App\Enums\UserRole::Admin ? 'Admin' : 'Penyewa') }}.
                </p>
            </div>

            @if ($user->role === \App\Enums\UserRole::Owner)
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="text-sm text-gray-500">Properti</div>
                        <div class="mt-1 text-3xl font-semibold text-gray-900">{{ $summary['properties'] }}</div>
                    </div>
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="text-sm text-gray-500">Total kamar</div>
                        <div class="mt-1 text-3xl font-semibold text-gray-900">{{ $summary['rooms'] }}</div>
                    </div>
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="text-sm text-gray-500">Kamar tersedia</div>
                        <div class="mt-1 text-3xl font-semibold text-emerald-600">{{ $summary['available'] }}</div>
                    </div>
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="text-sm text-gray-500">Kamar terisi</div>
                        <div class="mt-1 text-3xl font-semibold text-indigo-600">{{ $summary['occupied'] }}</div>
                    </div>
                </div>

                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Penyewa aktif</h3>
                            <p class="mt-1 text-sm text-gray-600">Pantau kamar, tagihan berikutnya, dan status pembayaran.</p>
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $activeBookings->count() }} penyewa</span>
                    </div>

                    @if ($activeBookings->isEmpty())
                        <p class="mt-6 rounded-md bg-gray-50 p-4 text-sm text-gray-500">Belum ada penyewa aktif.</p>
                    @else
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead class="text-xs uppercase tracking-wide text-gray-500">
                                    <tr>
                                        <th class="px-3 py-3 font-medium">Penyewa</th>
                                        <th class="px-3 py-3 font-medium">Kamar</th>
                                        <th class="px-3 py-3 font-medium">Tagihan berikutnya</th>
                                        <th class="px-3 py-3 font-medium">Status bayar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($activeBookings as $activeBooking)
                                        @php($nextInvoice = $activeBooking->invoices->first())
                                        <tr>
                                            <td class="px-3 py-3 font-medium text-gray-900">{{ $activeBooking->tenant->name }}</td>
                                            <td class="px-3 py-3 text-gray-600">{{ $activeBooking->room->property->name }} · {{ $activeBooking->room->name }}</td>
                                            <td class="px-3 py-3 text-gray-600">{{ $activeBooking->next_billing_date?->format('d M Y') ?? '—' }}</td>
                                            <td class="px-3 py-3">
                                                @if ($nextInvoice)
                                                    <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">{{ $nextInvoice->status->label() }}</span>
                                                @else
                                                    <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">Tidak ada tagihan terbuka</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900">Properti Saya</h3>
                    <p class="mt-1 text-sm text-gray-600">Kelola properti dan kamar, atur harga, fasilitas, serta foto.</p>
                    <a href="{{ route('owner.properties.index') }}"
                       class="mt-4 inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Buka Properti Saya
                    </a>
                </div>
            @elseif ($user->role === \App\Enums\UserRole::Tenant)
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900">Cari Kos</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Jelajahi katalog kos dan kontrakan, saring berdasarkan lokasi, harga, dan fasilitas, lalu hubungi pemiliknya langsung.
                    </p>
                    <a href="{{ route('catalog.index') }}"
                       class="mt-4 inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Buka Katalog
                    </a>
                </div>
            @else
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900">Panel Admin</h3>
                    <p class="mt-1 text-sm text-gray-600">Moderasi listing dan pemantauan transaksi akan tersedia di tahap berikutnya.</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
