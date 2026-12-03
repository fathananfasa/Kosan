<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">
            Lengkapi Profil
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[var(--surface)] overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <p class="text-sm text-[var(--muted)]">
                        Kami perlu nomor WhatsApp kamu sebelum bisa membooking kamar atau menerbitkan properti.
                    </p>

                    <form method="POST" action="{{ route('profile.complete.store') }}" class="mt-6">
                        @csrf

                        <div>
                            <x-input-label for="phone" value="Nomor WhatsApp" />
                            <x-text-input id="phone" class="block mt-1 w-full" type="text" name="phone" :value="old('phone', $user->phone)" required autofocus autocomplete="tel" placeholder="08xxxxxxxxxx" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <div class="mt-6 flex justify-end">
                            <x-primary-button>Simpan</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
