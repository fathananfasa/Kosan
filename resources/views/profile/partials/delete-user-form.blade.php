<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-[var(--ink)]">
            Hapus Akun
        </h2>

        <p class="mt-1 text-sm text-[var(--muted)]">
            Setelah akun dihapus, semua data dan sumber dayanya akan hilang permanen. Sebelum menghapus, unduh dulu data yang ingin kamu simpan.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-[var(--ink)]">
                Yakin ingin menghapus akun?
            </h2>

            <p class="mt-1 text-sm text-[var(--muted)]">
                Setelah akun dihapus, semua data akan hilang permanen. Masukkan password untuk mengonfirmasi penghapusan akun.
            </p>

            @if ($errors->userDeletion->has('userDeletion'))
                <div class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->userDeletion->first('userDeletion') }}
                </div>
            @endif

            @if ($user->password !== null)
                <div class="mt-6">
                    <x-input-label for="password" value="Password" class="sr-only" />

                    <x-text-input
                        id="password"
                        name="password"
                        type="password"
                        class="mt-1 block w-3/4"
                        placeholder="Password"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                </div>
            @endif

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Hapus Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
