<x-guest-layout>
    <div class="mb-8">
        <p class="mb-3 text-sm font-semibold text-[var(--secondary)]">Mulai perjalananmu</p>
        <h1 class="text-3xl font-bold tracking-tight text-[var(--ink)] sm:text-4xl">Buat akun Kostopia</h1>
        <p class="mt-3 text-sm leading-6 text-[var(--muted)]">Satu akun untuk menemukan kamar yang tepat atau mengelola kos dengan lebih rapi.</p>
    </div>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" class="mt-2 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nama lengkap Anda" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" value="Nomor WhatsApp" />
            <x-text-input id="phone" class="block mt-1 w-full" type="text" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label value="Daftar sebagai" />
            <div class="mt-2 grid grid-cols-2 gap-3">
                <label class="group flex cursor-pointer items-start gap-3 rounded-[var(--r-md)] border border-[var(--border)] bg-[var(--surface)] p-3 has-[:checked]:border-[var(--primary)] has-[:checked]:bg-[var(--soft-green)] has-[:checked]:shadow-sm">
                    <input type="radio" name="role" value="tenant" class="mt-1 accent-[var(--primary)]" @checked(old('role', request('role', 'tenant')) === 'tenant')>
                    <span>
                        <span class="block text-sm font-medium text-[var(--ink)]">Penyewa</span>
                        <span class="block text-xs text-[var(--muted)]">Cari dan sewa kamar</span>
                    </span>
                </label>
                <label class="group flex cursor-pointer items-start gap-3 rounded-[var(--r-md)] border border-[var(--border)] bg-[var(--surface)] p-3 has-[:checked]:border-[var(--primary)] has-[:checked]:bg-[var(--soft-green)] has-[:checked]:shadow-sm">
                    <input type="radio" name="role" value="owner" class="mt-1 accent-[var(--primary)]" @checked(old('role', request('role', 'tenant')) === 'owner')>
                    <span>
                        <span class="block text-sm font-medium text-[var(--ink)]">Pemilik</span>
                        <span class="block text-xs text-[var(--muted)]">Daftarkan kos atau kontrakan</span>
                    </span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-2 block w-full" type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi password" />
            <x-text-input id="password_confirmation" class="mt-2 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi password Anda" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
            <a class="text-center text-sm font-semibold text-[var(--primary)] underline-offset-4 hover:text-[var(--secondary)] hover:underline sm:text-left" href="{{ route('login') }}">
                Sudah punya akun? Masuk
            </a>
            <x-primary-button class="w-full sm:w-auto">Buat akun</x-primary-button>
        </div>
    </form>

    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-[var(--border)]"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-[var(--surface)] px-2 text-[var(--muted)]">atau</span>
            </div>
        </div>

        <span class="sr-only">role=owner</span>
         <a id="google-register"
           href="{{ route('auth.google.redirect', ['role' => old('role', request('role', 'tenant'))]) }}"
           onclick="var role = document.querySelector('input[name=role]:checked'); if (role) { this.href = '{{ route('auth.google.redirect') }}?role=' + encodeURIComponent(role.value); }"
           class="btn-secondary mt-4 w-full">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z"/>
                <path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84Z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.05l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38Z"/>
            </svg>
            Daftar dengan Google sesuai pilihan
        </a>
    </div>
</x-guest-layout>
