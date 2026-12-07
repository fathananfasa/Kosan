<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name', 'Kostopia')) — {{ config('app.name', 'Kostopia') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        <link rel="icon" type="image/png" href="{{ asset('favicon/favicon-96x96.png') }}" sizes="96x96">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon/favicon.svg') }}">
<link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="homey-shell min-h-screen">
        <header class="homey-header sticky top-0 z-[1100] border-b">
            <div class="mx-auto flex min-h-[76px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('catalog.index') }}" class="brand"><img src="{{ asset('Kostopia.webp') }}" alt="Kostopia"></a>
                <nav class="flex items-center gap-2 text-sm sm:gap-3">
                    <a href="{{ route('catalog.index') }}" class="rounded-full px-3 py-2 text-[var(--muted)] hover:text-[var(--ink)]">Cari kos</a>
                    @auth
                        @if (Auth::user()->role === \App\Enums\UserRole::Owner)<a href="{{ route('owner.properties.index') }}" class="hidden rounded-full px-3 py-2 text-[var(--muted)] hover:text-[var(--ink)] sm:inline">Properti Saya</a>@endif
                        <a href="{{ route('dashboard') }}" class="homey-button">Dasbor</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full px-3 py-2 text-[var(--muted)] hover:text-[var(--ink)]">Masuk</a>
                        <a href="{{ route('register') }}" class="homey-button">Daftar</a>
                    @endauth
                </nav>
            </div>
        </header>
        <main>@yield('content')</main>
        <footer class="mt-16 border-t border-[var(--border)] py-8 text-center text-sm text-[var(--muted)]">Kostopia — menemukan tempat pulang yang terasa pas.</footer>
        @stack('scripts')
    </body>
</html>