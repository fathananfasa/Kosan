<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Kostopia') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="homey-shell min-h-screen">
        <main class="mx-auto grid min-h-screen max-w-7xl items-center gap-10 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(28rem,34rem)] lg:gap-20 lg:px-10 lg:py-12">
            <section class="hidden lg:block" aria-label="Tentang Kostopia">
                <a href="{{ route('catalog.index') }}" class="brand"><img src="{{ asset('Kostopia.webp') }}" alt="Kostopia"><span>Kostopia</span></a>
                <div class="mt-20 max-w-xl">
                    <p class="mb-5 text-sm font-bold uppercase tracking-[.16em] text-[var(--secondary)]">Tempat pulang dimulai dari sini</p>
                    <h1 class="text-6xl font-extrabold leading-[.98]">Cari kos yang <span class="text-[var(--primary)]">terasa pas.</span></h1>
                    <p class="mt-7 max-w-md text-lg leading-8 text-[var(--muted)]">Lihat pilihan kamar apa adanya, hubungi pemilik langsung, lalu pilih dengan tenang.</p>
                </div>
                <div class="mt-16 grid max-w-lg grid-cols-3 gap-4 border-t border-[var(--border)] pt-5 text-sm">
                    <div><strong class="block text-xl text-[var(--primary)]">01</strong><span class="mt-1 block text-[var(--muted)]">Jelajahi</span></div>
                    <div><strong class="block text-xl text-[var(--primary)]">02</strong><span class="mt-1 block text-[var(--muted)]">Bandingkan</span></div>
                    <div><strong class="block text-xl text-[var(--primary)]">03</strong><span class="mt-1 block text-[var(--muted)]">Booking</span></div>
                </div>
            </section>
            <section class="w-full max-w-lg justify-self-center">
                <a href="{{ route('catalog.index') }}" class="brand mx-auto lg:hidden"><img src="{{ asset('Kostopia.webp') }}" alt="Kostopia"><span>Kostopia</span></a>
                <div class="homey-card mt-7 p-6 sm:p-9 lg:mt-0">{{ $slot }}</div>
                <p class="mt-5 text-center text-xs text-[var(--muted)]">Aman, jelas, dan langsung dengan pemilik kos.</p>
            </section>
        </main>
    </body>
</html>
