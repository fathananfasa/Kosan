<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Properti Saya</h2>
            <a href="{{ route('owner.properties.create') }}"
               class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Tambah Properti
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                @if ($properties->isEmpty())
                    <div class="p-6 text-gray-600">
                        Belum ada properti. Mulai dengan menambahkan kos atau kontrakan pertama kamu.
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Nama</th>
                                <th class="px-6 py-3">Tipe</th>
                                <th class="px-6 py-3">Kota</th>
                                <th class="px-6 py-3">Kamar</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($properties as $property)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $property->name }}
                                        <div class="text-xs text-gray-500">{{ $property->address }}</div>
                                    </td>
                                    <td class="px-6 py-4">{{ $property->type->label() }}</td>
                                    <td class="px-6 py-4">{{ $property->city }}</td>
                                    <td class="px-6 py-4">{{ $property->rooms_count }}</td>
                                    <td class="px-6 py-4">
                                        @if ($property->is_published)
                                            <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700">Terbit</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">Draft</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('owner.properties.rooms.index', $property) }}"
                                               class="text-gray-700 hover:text-gray-900">Kamar</a>
                                            <a href="{{ route('owner.properties.edit', $property) }}"
                                               class="text-indigo-600 hover:text-indigo-800">Edit</a>

                                            @if ($property->is_published)
                                                <form method="POST" action="{{ route('owner.properties.unpublish', $property) }}">
                                                    @csrf
                                                    @method('patch')
                                                    <button type="submit" class="text-gray-600 hover:text-gray-800">Sembunyikan</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('owner.properties.publish', $property) }}">
                                                    @csrf
                                                    @method('patch')
                                                    <button type="submit" class="text-green-600 hover:text-green-800">Terbitkan</button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('owner.properties.destroy', $property) }}"
                                                  onsubmit="return confirm('Hapus properti ini beserta semua kamarnya?')">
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

                    <div class="border-t border-gray-100 px-6 py-4">
                        {{ $properties->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
