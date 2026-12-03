<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold leading-tight text-[var(--ink)]">Dasbor</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="homey-card p-6">
                <p class="text-[var(--ink)]">Halo, <span class="font-semibold">{{ $user->name }}</span>.</p>
                <p class="mt-1 text-sm text-[var(--muted)]">
                    Masuk sebagai {{ $user->role === \App\Enums\UserRole::Owner ? 'Pemilik' : ($user->role === \App\Enums\UserRole::Admin ? 'Admin' : 'Penyewa') }}.
                </p>
            </div>

            @if ($user->role === \App\Enums\UserRole::Owner)
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="homey-card p-6">
                        <div class="text-sm text-[var(--muted)]">Properti</div>
                        <div class="mt-1 text-3xl font-bold text-[var(--primary)]">{{ $summary['properties'] }}</div>
                    </div>
                    <div class="homey-card p-6">
                        <div class="text-sm text-[var(--muted)]">Total kamar</div>
                        <div class="mt-1 text-3xl font-bold text-[var(--primary)]">{{ $summary['rooms'] }}</div>
                    </div>
                    <div class="homey-card p-6">
                        <div class="text-sm text-[var(--muted)]">Kamar tersedia</div>
                        <div class="mt-1 text-3xl font-semibold text-[var(--primary)]">{{ $summary['available'] }}</div>
                    </div>
                    <div class="homey-card p-6">
                        <div class="text-sm text-[var(--muted)]">Kamar terisi</div>
                        <div class="mt-1 text-3xl font-semibold text-[var(--secondary)]">{{ $summary['occupied'] }}</div>
                    </div>
                </div>

                <div class="homey-card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-medium text-[var(--ink)]">Penyewa aktif</h3>
                            <p class="mt-1 text-sm text-[var(--muted)]">Pantau kamar, tagihan berikutnya, dan status pembayaran.</p>
                        </div>
                        <span class="rounded-full status-badge status-badge-success">{{ $activeBookings->count() }} penyewa</span>
                    </div>

                    @if ($activeBookings->isEmpty())
                        <p class="mt-6 rounded-md bg-gray-50 p-4 text-sm text-[var(--muted)]">Belum ada penyewa aktif.</p>
                    @else
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead class="text-xs uppercase tracking-wide text-[var(--muted)]">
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
                                            <td class="px-3 py-3 font-medium text-[var(--ink)]">{{ $activeBooking->tenant->name }}</td>
                                            <td class="px-3 py-3 text-[var(--muted)]">{{ $activeBooking->room->property->name }} · {{ $activeBooking->room->name }}</td>
                                            <td class="px-3 py-3 text-[var(--muted)]">{{ $activeBooking->next_billing_date?->format('d M Y') ?? '—' }}</td>
                                            <td class="px-3 py-3">
                                                @if ($nextInvoice)
                                                    <span class="status-badge status-badge-warning">{{ $nextInvoice->status->label() }}</span>
                                                @else
                                                    <span class="status-badge status-badge-success">Tidak ada tagihan terbuka</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="homey-card p-6">
                    <h3 class="text-lg font-medium text-[var(--ink)]">Properti Saya</h3>
                    <p class="mt-1 text-sm text-[var(--muted)]">Kelola properti dan kamar, atur harga, fasilitas, serta foto.</p>
                    <a href="{{ route('owner.properties.index') }}"
                       class="homey-button mt-4">
                        Buka Properti Saya
                    </a>
                </div>
            @elseif ($user->role === \App\Enums\UserRole::Tenant)
                <div class="homey-card p-6">
                    <h3 class="text-lg font-medium text-[var(--ink)]">Cari Kos</h3>
                    <p class="mt-1 text-sm text-[var(--muted)]">
                        Jelajahi katalog kos dan kontrakan, saring berdasarkan lokasi, harga, dan fasilitas, lalu hubungi pemiliknya langsung.
                    </p>
                    <a href="{{ route('catalog.index') }}"
                       class="homey-button mt-4">
                        Buka Katalog
                    </a>
                </div>
            @else
                <div class="homey-card p-6">
                    <h3 class="text-lg font-medium text-[var(--ink)]">Panel Admin</h3>
                    <p class="mt-1 text-sm text-[var(--muted)]">Moderasi listing dan pemantauan transaksi akan tersedia di tahap berikutnya.</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
