@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-[var(--primary)] text-start text-base font-medium text-[var(--primary)] bg-[var(--soft-green)] focus:outline-none focus:text-[var(--primary-dark)] focus:bg-[var(--soft-green)] focus:border-[var(--primary-dark)] transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-[var(--muted)] hover:text-[var(--ink)] hover:bg-gray-50 hover:border-[var(--border)] focus:outline-none focus:text-[var(--ink)] focus:bg-gray-50 focus:border-[var(--border)] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
