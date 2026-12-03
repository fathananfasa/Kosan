<x-guest-layout>
    <div class="mb-8">
        <p class="mb-3 text-sm font-semibold text-[var(--secondary)]">Selamat datang kembali</p>
        <h1 class="text-3xl font-bold tracking-tight text-[var(--ink)] sm:text-4xl">Masuk ke Kostopia</h1>
        <p class="mt-3 max-w-sm text-sm leading-6 text-[var(--muted)]">Temukan tempat tinggal yang terasa seperti rumah, atau kelola properti Anda dengan lebih mudah.</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-[var(--primary)] underline-offset-4 hover:text-[var(--secondary)] hover:underline" href="{{ route('password.request') }}">Lupa password?</a>
                @endif
            </div>
            <x-text-input id="password" class="mt-2 block w-full" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password Anda" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex cursor-pointer items-center gap-3 text-sm text-[var(--muted)]">
            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-[var(--border)] text-[var(--primary)] shadow-sm focus:ring-[var(--secondary)]" name="remember">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <x-primary-button class="w-full">Masuk ke akun</x-primary-button>
    </form>

    <div class="my-7 flex items-center gap-3" aria-hidden="true">
        <div class="h-px flex-1 bg-[var(--border)]"></div>
        <span class="text-xs font-semibold text-[var(--muted)]">atau lanjut dengan</span>
        <div class="h-px flex-1 bg-[var(--border)]"></div>
    </div>

    <div class="space-y-3">
        <a href="{{ route('auth.google.redirect', ['role' => 'tenant']) }}" class="btn-secondary w-full">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z"/><path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84Z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.05l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38Z"/>
            </svg>
            Masuk dengan Google
        </a>
    </div>

    <p class="mt-8 text-center text-sm text-[var(--muted)]">Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-[var(--primary)] underline-offset-4 hover:text-[var(--secondary)] hover:underline">Daftar sekarang</a>
    </p>
</x-guest-layout>
