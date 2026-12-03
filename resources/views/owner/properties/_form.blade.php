@php($property = $property ?? null)

<form method="POST"
      action="{{ $property ? route('owner.properties.update', $property) : route('owner.properties.store') }}"
      class="space-y-5">
    @csrf
    @if ($property)
        @method('put')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <x-input-label for="name" value="Nama properti" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                          :value="old('name', $property->name ?? '')" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="type" value="Tipe" />
            <select id="type" name="type" class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">
                @foreach (App\Enums\PropertyType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $property?->type?->value ?? 'kos') === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="gender_type" value="Jenis penghuni" />
            <select id="gender_type" name="gender_type" class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">
                @foreach (App\Enums\GenderType::cases() as $gender)
                    <option value="{{ $gender->value }}" @selected(old('gender_type', $property?->gender_type?->value ?? 'campur') === $gender->value)>
                        {{ $gender->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('gender_type')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" value="Deskripsi" />
            <textarea id="description" name="description" rows="4"
                      class="mt-1 block w-full rounded-md border-[var(--border)] shadow-sm focus:border-[var(--primary)] focus:ring-[var(--primary)]">{{ old('description', $property->description ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address" value="Alamat" />
            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full"
                          :value="old('address', $property->address ?? '')" required />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="city" value="Kota" />
            <x-text-input id="city" name="city" type="text" class="mt-1 block w-full"
                          :value="old('city', $property->city ?? '')" required />
            <x-input-error :messages="$errors->get('city')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="district" value="Kecamatan" />
            <x-text-input id="district" name="district" type="text" class="mt-1 block w-full"
                          :value="old('district', $property->district ?? '')" />
            <x-input-error :messages="$errors->get('district')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="latitude" value="Latitude" />
            <x-text-input id="latitude" name="latitude" type="number" step="any" class="mt-1 block w-full"
                          :value="old('latitude', $property->latitude ?? '')" placeholder="-6.8900000" />
            <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="longitude" value="Longitude" />
            <x-text-input id="longitude" name="longitude" type="number" step="any" class="mt-1 block w-full"
                          :value="old('longitude', $property->longitude ?? '')" placeholder="107.6100000" />
            <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="contact_whatsapp" value="Nomor WhatsApp" />
            <x-text-input id="contact_whatsapp" name="contact_whatsapp" type="text" class="mt-1 block w-full"
                          :value="old('contact_whatsapp', $property->contact_whatsapp ?? '')" required placeholder="08xxxxxxxxxx" />
            <x-input-error :messages="$errors->get('contact_whatsapp')" class="mt-2" />
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('owner.properties.index') }}" class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Batal</a>
        <x-primary-button>{{ $property ? 'Simpan perubahan' : 'Simpan properti' }}</x-primary-button>
    </div>
</form>
