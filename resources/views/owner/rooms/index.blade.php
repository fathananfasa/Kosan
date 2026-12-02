<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Kamar &mdash; {{ $property->name }}</h2>
                <a href="{{ route('owner.properties.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Kembali ke properti</a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('owner.properties.rooms.bulk-create', $property) }}"
                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                    Tambah Massal
                </a>
                <a href="{{ route('owner.properties.rooms.bulk-edit', $property) }}"
                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                    Ubah Massal
                </a>
                <a href="{{ route('owner.properties.rooms.create', $property) }}"
                   class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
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

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                @if ($rooms->isEmpty())
                    <div class="p-6 text-gray-600">Belum ada kamar. Tambahkan kamar satu per satu atau gunakan tambah massal.</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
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
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $room->name }}
                                        <div class="text-xs text-gray-500">{{ $room->size_m2 ? $room->size_m2.' m²' : '' }}</div>
                                    </td>
                                    <td class="px-6 py-4">Rp {{ number_format($room->price_monthly, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4 text-xs text-gray-600">{{ $room->facilities->pluck('name')->join(', ') ?: '-' }}</td>
                                    <td class="px-6 py-4">{{ $room->photos->count() }}</td>
                                    <td class="px-6 py-4">{{ $room->status->label() }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('owner.properties.rooms.edit', [$property, $room]) }}" class="text-indigo-600 hover:text-indigo-800">Edit</a>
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
