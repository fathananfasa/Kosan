<x-guest-layout>
    <div class="mb-4 text-sm text-[var(--muted)]">
        Terima kasih sudah mendaftar. Sebelum mulai, verifikasi email kamu dengan mengklik tautan yang baru kami kirim. Kalau tidak menerima email, kami bisa mengirim ulang.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            Tautan verifikasi baru sudah dikirim ke email yang kamu daftarkan.
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim ulang email verifikasi
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-[var(--muted)] hover:text-[var(--ink)] rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[var(--secondary)]">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
