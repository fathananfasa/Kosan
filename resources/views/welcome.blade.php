<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kostopia — tempat pulang yang pas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="homey-shell min-h-screen">
    <header class="homey-header border-b">
        <div class="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-5 sm:px-8">
            <a href="/" class="brand"><img src="{{ asset('Kostopia.webp') }}" alt="Kostopia"><span>Kostopia</span></a>
            <nav class="flex items-center gap-1 text-sm">
                <a href="{{ route('catalog.index') }}" class="nav-link">Jelajahi kos</a>
                @auth
                    <a href="{{ url('/dashboard') }}" class="homey-button">Dasbor</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                    <a href="{{ route('register') }}" class="homey-button">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>
    <main>
        <section class="hero-grid mx-auto max-w-7xl px-5 pb-20 pt-14 sm:px-8 lg:pb-28 lg:pt-20">
            <div class="hero-copy">
                <p class="hero-kicker">Kostopia / 2024</p>
                <h1>Ruang yang pas untuk <span>cerita</span> kamu.</h1>
                <p class="hero-lede">Cari kos yang informasinya jelas, pemiliknya bisa dihubungi langsung, dan rasanya cocok bahkan sebelum kamu pindah.</p>
                <div class="hero-actions">
                    <a href="{{ route('catalog.index') }}" class="homey-button homey-button-large">Mulai mencari kos <span aria-hidden="true">↗</span></a>
                    <a href="{{ route('register') }}?role=owner" class="homey-button-light homey-button-large">Saya pemilik kos</a>
                </div>
                <p class="hero-note"><span class="pulse-dot"></span> Pilihan kos terkurasi, tanpa perantara berbelit</p>
            </div>
            <div class="hero-visual" aria-label="Contoh kartu kos tersedia">
                <div class="visual-stamp">pilih<br>yang terasa<br>pulang</div>
                <div class="listing-sheet">
                    <div class="sheet-top"><span>KAMAR TERSEDIA</span><span class="sheet-mark">K</span></div>
                    <div class="room-photo"><div class="window-shape"></div><div class="plant-shape"></div><div class="bed-shape"></div></div>
                    <div class="sheet-info"><div><h2>Kost Taman Sari</h2><p>Ciputat · dekat kampus</p></div><strong>Rp1,2 jt<small>/bln</small></strong></div>
                    <div class="sheet-footer"><span>✓ Dikelola pemilik</span><a href="{{ route('catalog.index') }}">Lihat detail <span aria-hidden="true">→</span></a></div>
                </div>
            </div>
        </section>
        <section class="promise-row mx-auto max-w-7xl border-t px-5 py-10 sm:px-8">
            <div><p class="promise-number">01</p><h2>Lihat apa adanya</h2><p>Fasilitas, lokasi, dan harga tersusun jelas sejak awal.</p></div>
            <div><p class="promise-number">02</p><h2>Kenal pemiliknya</h2><p>Tanya hal penting langsung, tanpa rantai perantara.</p></div>
            <div><p class="promise-number">03</p><h2>Pilih dengan tenang</h2><p>Bandingkan tempat yang benar-benar sesuai kebutuhanmu.</p></div>
        </section>
    </main>
</body>
</html>
