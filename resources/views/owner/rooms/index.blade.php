<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Kamar &mdash; {{ $property->name }}</h2>
                <a href="{{ route('owner.properties.index') }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Kembali ke properti</a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('owner.properties.rooms.bulk-create', $property) }}"
                   class="inline-flex items-center rounded-md border border-[var(--border)] bg-[var(--surface)] px-4 py-2 text-xs font-semibold uppercase tracking-widest text-[var(--ink)] hover:bg-gray-50">
                    Tambah Massal
                </a>
                <a href="{{ route('owner.properties.rooms.bulk-edit', $property) }}"
                   class="inline-flex items-center rounded-md border border-[var(--border)] bg-[var(--surface)] px-4 py-2 text-xs font-semibold uppercase tracking-widest text-[var(--ink)] hover:bg-gray-50">
                    Ubah Massal
                </a>
                <a href="{{ route('owner.properties.rooms.create', $property) }}"
                   class="inline-flex items-center rounded-md homey-button">
                    Tambah Kamar
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="overflow-hidden bg-[var(--surface)] shadow-sm sm:rounded-lg">
                @if ($rooms->isEmpty())
                    <div class="p-6 text-[var(--muted)]">Belum ada kamar. Tambahkan kamar satu per satu atau gunakan tambah massal.</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-[var(--muted)]">
                            <tr>
                                <th class="px-6 py-3">Kamar</th>
                                <th class="px-6 py-3">Harga / bulan</th>
                                <th class="px-6 py-3">Fasilitas</th>
                                <th class="px-6 py-3">Foto</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($rooms as $room)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-[var(--ink)]">
                                        {{ $room->name }}
                                        <div class="text-xs text-[var(--muted)]">{{ $room->size_m2 ? $room->size_m2.' m²' : '' }}</div>
                                    </td>
                                    <td class="px-6 py-4">Rp {{ number_format($room->price_monthly, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4 text-xs text-[var(--muted)]">{{ $room->facilities->pluck('name')->join(', ') ?: '-' }}</td>
                                    <td class="px-6 py-4">{{ $room->photos->count() }}</td>
                                    <td class="px-6 py-4">{{ $room->status->label() }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('owner.properties.rooms.edit', [$property, $room]) }}" class="text-[var(--primary)] hover:text-[var(--primary-dark)]">Edit</a>
                                            <form method="POST" action="{{ route('owner.properties.rooms.destroy', [$property, $room]) }}"
                                                  onsubmit="return confirm('Hapus kamar ini?')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
