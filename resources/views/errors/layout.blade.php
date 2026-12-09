<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Terjadi kesalahan') — {{ config('app.name', 'Kostopia') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        <link rel="icon" type="image/png" href="{{ asset('favicon/favicon-96x96.png') }}" sizes="96x96">
        <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}">
        @vite(['resources/css/app.css'])
    </head>
    <body class="homey-shell flex min-h-screen flex-col">
        <header class="homey-header border-b">
            <div class="mx-auto flex min-h-[76px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="brand">
                    <img src="{{ asset('Kostopia.webp') }}" alt="Kostopia">
                </a>
                <a href="{{ url('/') }}" class="nav-link text-sm">Beranda</a>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 items-center px-4 py-16 sm:px-6 lg:px-8">
            <div class="homey-card w-full p-8 sm:p-12">
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-[var(--secondary)]">Galat @yield('code')</p>
                <p class="mt-4 text-[clamp(4rem,12vw,7rem)] font-extrabold leading-none tracking-tight text-[var(--primary)]">@yield('code')</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[var(--ink)] sm:text-4xl">@yield('heading')</h1>
                <p class="mt-4 max-w-xl leading-relaxed text-[var(--muted)]">@yield('message')</p>
                <div class="mt-8 flex flex-wrap gap-3">@yield('actions')</div>
            </div>
        </main>

        <footer class="border-t border-[var(--border)] py-8 text-center text-sm text-[var(--muted)]">Kostopia — menemukan tempat pulang yang terasa pas.</footer>
    </body>
</html>
