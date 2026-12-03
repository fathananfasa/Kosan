<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Panel Admin</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="grid gap-6 sm:grid-cols-4">
                @foreach ([['label' => 'Listing', 'value' => $properties->count()], ['label' => 'User terbaru', 'value' => $users->count()], ['label' => 'Booking terbaru', 'value' => $bookings->count()], ['label' => 'Invoice terbaru', 'value' => $invoices->count()]] as $stat)
                    <div class="homey-card p-6">
                        <div class="text-sm text-[var(--muted)]">{{ $stat['label'] }}</div>
                        <div class="mt-1 text-3xl font-semibold text-[var(--ink)]">{{ $stat['value'] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="homey-card p-6">
                <h3 class="text-lg font-medium text-[var(--ink)]">Status akun</h3>
                <div class="mt-4 space-y-3 text-sm">
                    @forelse ($users as $user)
                        <div class="flex items-center justify-between gap-3 border-b border-[var(--border)] pb-3">
                            <div><p class="font-medium text-[var(--ink)]">{{ $user->name }}</p><p class="text-[var(--muted)]">{{ $user->email }} · {{ $user->role->value }}</p></div>
                            @if (! $user->isAdmin())
                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs font-semibold text-[var(--primary)] hover:underline">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            @else
                                <span class="text-xs text-[var(--muted)]">Admin dilindungi</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-[var(--muted)]">Belum ada user.</p>
                    @endforelse
                </div>
            </div>

            <div class="homey-card p-6">
                <h3 class="text-lg font-medium text-[var(--ink)]">Moderasi listing</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-[var(--muted)]">
                            <tr><th class="px-3 py-3">Properti</th><th class="px-3 py-3">Pemilik</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Aksi</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($properties as $property)
                                <tr>
                                    <td class="px-3 py-3 font-medium text-[var(--ink)]">{{ $property->name }}</td>
                                    <td class="px-3 py-3 text-[var(--muted)]">{{ $property->owner->email }}</td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $property->is_published ? 'bg-[var(--soft-green)] text-[var(--primary)]' : 'bg-gray-100 text-[var(--muted)]' }}">
                                            {{ $property->is_published ? 'Terbit' : 'Disembunyikan' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <form method="POST" action="{{ route('admin.properties.toggle', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-semibold text-[var(--primary)] hover:underline">{{ $property->is_published ? 'Sembunyikan' : 'Terbitkan' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-[var(--muted)]">Belum ada listing.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="homey-card p-6">
                    <h3 class="text-lg font-medium text-[var(--ink)]">Booking terbaru</h3>
                    <div class="mt-4 space-y-3 text-sm">
                        @forelse ($bookings as $booking)
                            <div class="flex justify-between gap-3 border-b border-[var(--border)] pb-3"><span>{{ $booking->tenant->name }} · {{ $booking->room->property->name }}</span><span class="font-medium">{{ $booking->status->label() }}</span></div>
                        @empty
                            <p class="text-[var(--muted)]">Belum ada booking.</p>
                        @endforelse
                    </div>
                </div>
                <div class="homey-card p-6">
                    <h3 class="text-lg font-medium text-[var(--ink)]">Invoice terbaru</h3>
                    <div class="mt-4 space-y-3 text-sm">
                        @forelse ($invoices as $invoice)
                            <div class="flex justify-between gap-3 border-b border-[var(--border)] pb-3"><span>{{ $invoice->order_id }} · {{ $invoice->booking->tenant->name }}</span><span class="font-medium">{{ $invoice->status->label() }}</span></div>
                        @empty
                            <p class="text-[var(--muted)]">Belum ada invoice.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
