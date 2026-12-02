<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Kosan') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">
        <header class="border-b border-gray-100 bg-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="/" class="text-lg font-semibold tracking-tight">{{ config('app.name', 'Kosan') }}</a>

                <nav class="flex items-center gap-3 text-sm">
                    @auth
                        <a href="{{ url('/dashboard') }}"
                           class="rounded-md bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-700">
                            Dasbor
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-2 text-gray-600 hover:text-gray-900">Masuk</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="rounded-md bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-700">
                                Daftar
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-20 text-center sm:px-6 lg:px-8">
            <h1 class="text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">
                Cari kos dan kontrakan tanpa ribet
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-gray-600">
                Platform yang mempertemukan penyewa dengan pemilik kos secara langsung.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @auth
                    <a href="{{ url('/dashboard') }}"
                       class="rounded-md bg-gray-800 px-6 py-3 text-sm font-semibold text-white hover:bg-gray-700">
                        Buka Dasbor
                    </a>
                @else
                    <a href="{{ route('register') }}"
                       class="rounded-md bg-gray-800 px-6 py-3 text-sm font-semibold text-white hover:bg-gray-700">
                        Daftar sebagai pencari kos
                    </a>
                    <a href="{{ route('register') }}?role=owner"
                       class="rounded-md border border-gray-300 bg-white px-6 py-3 text-sm font-semibold text-gray-800 hover:bg-gray-50">
                        Saya pemilik kos
                    </a>
                @endauth
            </div>
        </main>
    </body>
</html>
