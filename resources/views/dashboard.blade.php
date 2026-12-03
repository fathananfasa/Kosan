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
                <div class="grid gap-6 sm:grid-cols-3">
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
