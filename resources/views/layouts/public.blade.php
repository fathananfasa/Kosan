<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Kosan')) — {{ config('app.name', 'Kosan') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">
        <header class="border-b border-gray-100 bg-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('catalog.index') }}" class="text-lg font-semibold tracking-tight">
                    {{ config('app.name', 'Kosan') }}
                </a>

                <nav class="flex items-center gap-2 text-sm sm:gap-3">
                    <a href="{{ route('catalog.index') }}" class="rounded-md px-3 py-2 text-gray-600 hover:text-gray-900">
                        Cari Kos
                    </a>

                    @auth
                        @if (Auth::user()->role === \App\Enums\UserRole::Owner)
                            <a href="{{ route('owner.properties.index') }}" class="hidden rounded-md px-3 py-2 text-gray-600 hover:text-gray-900 sm:inline">
                                Properti Saya
                            </a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="rounded-md bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-700">
                            Dasbor
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-gray-600 hover:text-gray-900">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="rounded-md bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-700">
                            Daftar
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            @yield('content')
        </main>

        <footer class="mt-12 border-t border-gray-100 bg-white py-6 text-center text-sm text-gray-500">
            {{ config('app.name', 'Kosan') }} — cari kos dan kontrakan langsung dari pemiliknya.
        </footer>

        @stack('scripts')
    </body>
</html>
