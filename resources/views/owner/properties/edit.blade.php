<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Edit Properti</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="homey-card p-6">
                @include('owner.properties._form', ['property' => $property])
            </div>
        </div>
    </div>
</x-app-layout>
